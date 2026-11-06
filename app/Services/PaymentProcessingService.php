<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentManager;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Owns the payment lifecycle end to end.
 *
 * Two rules are absolute and encoded here rather than left to callers:
 *
 *  1. An order is never marked paid from a browser redirect. The callback's
 *     query string is treated as a hint only; money is confirmed by calling
 *     the gateway's verify endpoint server-side with the exact amount we
 *     originally requested.
 *  2. Processing is idempotent. A customer refreshing the callback page, or a
 *     gateway retrying, must not double-record a payment, double-transition an
 *     order, or release stock twice.
 */
class PaymentProcessingService
{
    public function __construct(
        private readonly PaymentManager $gateways,
        private readonly OrderStateMachine $stateMachine,
    ) {}

    /**
     * Create (or refresh) the payment attempt for an order and obtain the
     * redirect URL to send the customer to.
     *
     * @return array{payment: Payment, redirect_url: string}
     *
     * @throws CheckoutException when no gateway can settle the amount
     */
    public function initiate(Order $order, ?string $gatewayName = null): array
    {
        if ($order->isPaid()) {
            throw new CheckoutException('این سفارش قبلاً پرداخت شده است.');
        }

        if ($order->status === OrderStatus::Cancelled) {
            throw new CheckoutException('این سفارش لغو شده است و قابل پرداخت نیست.');
        }

        $gateway = $this->resolveGateway($gatewayName);

        // Reuse a pending attempt rather than stacking authorities — the
        // provider charges nothing until verify, but one open authority per
        // order keeps the audit trail readable.
        $payment = $order->payments()
            ->where('status', PaymentStatus::Pending)
            ->latest('id')
            ->first();

        if ($payment === null) {
            $payment = $order->payments()->create([
                'provider' => $gateway->name(),
                'status' => PaymentStatus::Pending,
                'amount' => $order->grand_total,
                'currency' => 'IRT',
            ]);
        }

        try {
            $result = $gateway->request([
                'amount' => $order->grand_total,
                'description' => CheckoutService::paymentDescription($order),
                'callback_url' => route('payment.callback', ['gateway' => $gateway->name()]),
                'mobile' => $order->phone,
                'email' => $order->email,
                'metadata' => ['order_id' => $order->number],
            ]);
        } catch (PaymentException $exception) {
            $this->gateways->logFailure('request', $exception, $payment->id);
            $payment->update([
                'status' => PaymentStatus::Failed,
                'failure_reason' => $exception->getMessage(),
            ]);

            throw new CheckoutException($exception->getMessage(), previous: $exception);
        }

        $payment->update([
            'provider' => $gateway->name(),
            'authority' => $result->authority,
            'status' => PaymentStatus::Pending,
            'failure_reason' => null,
        ]);

        $this->gateways->recordRequest($payment, [
            'amount' => $order->grand_total,
            'currency' => 'IRT',
            'order' => $order->number,
        ], $result->raw, 'requested');

        return ['payment' => $payment, 'redirect_url' => $result->redirectUrl];
    }

    /**
     * Handle the gateway's callback. Verifies server-side, then settles.
     *
     * @param  array<string, mixed>  $query  the callback query string
     * @return array{payment: Payment, order: Order, outcome: string}
     *
     * @throws CheckoutException when the callback references an unknown payment
     */
    public function handleCallback(string $gatewayName, array $query): array
    {
        $authority = (string) ($query['Authority'] ?? $query['authority'] ?? '');
        $status = strtoupper((string) ($query['Status'] ?? $query['status'] ?? ''));

        if ($authority === '') {
            throw new CheckoutException('پارامترهای بازگشت از درگاه ناقص است.');
        }

        $payment = Payment::query()->where('authority', $authority)->first();

        if ($payment === null) {
            Log::warning('Callback for unknown authority', ['authority' => $authority]);

            throw new CheckoutException('تراکنش مورد نظر یافت نشد.');
        }

        $order = $payment->order;

        // ---- Idempotency guard -------------------------------------------
        // Already settled: report the same success again without touching
        // stock, order status, or the audit trail a second time.
        if ($payment->status === PaymentStatus::Paid) {
            return ['payment' => $payment, 'order' => $order, 'outcome' => 'already_paid'];
        }

        // A terminal failure already recorded: don't re-verify a cancelled
        // redirect, but do allow a fresh attempt if the customer retries.
        if ($payment->status === PaymentStatus::Cancelled && $status !== 'OK') {
            return ['payment' => $payment, 'order' => $order, 'outcome' => 'cancelled'];
        }

        // The gateway says the user bailed. Do NOT mark paid; record the
        // cancellation so the next attempt starts clean.
        if ($status !== 'OK') {
            return $this->recordCancellation($payment, $order, $status);
        }

        // ---- Server-side verification ------------------------------------
        // Only now, after an explicit OK from the bank page, do we ask the
        // provider to confirm the money actually moved.
        $gateway = $this->resolveGateway($payment->provider ?: $gatewayName);

        try {
            $result = $gateway->verify([
                'authority' => $authority,
                'amount' => $payment->amount,
            ]);
        } catch (PaymentException $exception) {
            $this->gateways->logFailure('verify', $exception, $payment->id);
            $payment->update(['failure_reason' => $exception->getMessage()]);
            $this->gateways->recordVerify($payment, ['authority' => $authority, 'amount' => $payment->amount], $exception->raw, 'error');

            // Verification infrastructure failure: order stays pending, the
            // customer is told to check later. Never guess a result.
            return ['payment' => $payment, 'order' => $order, 'outcome' => 'verify_error'];
        }

        if (! $result->successful) {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'failure_reason' => $result->message,
            ]);

            $this->gateways->recordVerify($payment, [
                'authority' => $authority,
                'amount' => $payment->amount,
            ], $result->raw, 'rejected');

            return ['payment' => $payment->refresh(), 'order' => $order, 'outcome' => 'failed'];
        }

        return $this->settle($payment, $order, $result);
    }

    /* ------------------------------------------------------------
       Settling
        ------------------------------------------------------------ */

    /**
     * Mark a verified payment as paid and transition the order.
     * Runs in a transaction and is guarded by the payment status, so a
     * concurrent duplicate callback cannot settle twice.
     *
     * @return array{payment: Payment, order: Order, outcome: string}
     */
    private function settle(Payment $payment, Order $order, PaymentResult $result): array
    {
        return DB::transaction(function () use ($payment, $order, $result) {
            // Re-read under the transaction to close the race window.
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($locked->status === PaymentStatus::Paid) {
                return ['payment' => $locked, 'order' => $order->refresh(), 'outcome' => 'already_paid'];
            }

            $locked->update([
                'status' => PaymentStatus::Paid,
                'ref_id' => $result->refId,
                'card_hash' => $result->cardHash,
                'card_pan' => $result->cardPan,
                'paid_at' => now(),
                'failure_reason' => null,
                'raw_response' => json_encode($result->raw, JSON_UNESCAPED_UNICODE),
            ]);

            $this->gateways->recordVerify($locked, [
                'authority' => $locked->authority,
                'amount' => $locked->amount,
            ], $result->raw, 'verified');

            $order->payment_status = PaymentStatus::Paid;

            // Pending → paid (or on_hold → paid). The state machine records
            // history and refuses any transition that is not legal.
            if ($order->status->canTransitionTo(OrderStatus::Paid)) {
                $order->save();
                $this->stateMachine->transition($order, OrderStatus::Paid, 'Payment confirmed via '.$locked->provider);
            } else {
                $order->save();
            }

            return ['payment' => $locked, 'order' => $order->refresh(), 'outcome' => 'paid'];
        });
    }

    /**
     * Record an abandoned/cancelled attempt. The order stays pending and the
     * stock stays held so the customer can retry.
     *
     * @return array{payment: Payment, order: Order, outcome: string}
     */
    private function recordCancellation(Payment $payment, Order $order, string $status): array
    {
        $payment->update([
            'status' => PaymentStatus::Cancelled,
            'failure_reason' => 'Customer did not complete payment (Status='.$status.')',
        ]);

        $this->gateways->recordVerify($payment, [
            'authority' => $payment->authority,
            'amount' => $payment->amount,
        ], ['status' => $status], 'cancelled');

        return ['payment' => $payment, 'order' => $order, 'outcome' => 'cancelled'];
    }

    /**
     * Release an expired unpaid order's stock. Called by the scheduled
     * sweeper for orders that were never settled.
     */
    public function expire(Order $order): void
    {
        if ($order->isPaid() || $order->status->isTerminal()) {
            return;
        }

        $this->stateMachine->transition(
            $order,
            OrderStatus::Cancelled,
            'Auto-expired: payment not completed',
            null,
            ['source' => 'sweeper'],
        );

        $order->payments()
            ->where('status', PaymentStatus::Pending)
            ->get()
            ->each(fn (Payment $payment) => $payment->update(['status' => PaymentStatus::Cancelled]));
    }

    /** @throws CheckoutException */
    private function resolveGateway(?string $name): PaymentGateway
    {
        try {
            return $this->gateways->driver($name);
        } catch (\RuntimeException $exception) {
            throw new CheckoutException('درگاه پرداخت در دسترس نیست. لطفاً بعداً تلاش کنید.', previous: $exception);
        }
    }

    /**
     * Whether a paid order still needs its stock released — used by the
     * sweeper to avoid touching fulfilled orders.
     */
    public function shouldExpire(Order $order, int $minutes = 60): bool
    {
        if ($order->isPaid() || $order->status->isTerminal()) {
            return false;
        }

        return $order->created_at->lte(now()->subMinutes($minutes));
    }

    /** Guard used by the sweeper so a manual admin action is never undone. */
    public function canReleaseStock(Order $order): bool
    {
        return $order->status === OrderStatus::Cancelled && ! $order->isPaid();
    }
}
