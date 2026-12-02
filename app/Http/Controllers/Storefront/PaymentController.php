<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ErrorSeverity;
use App\Http\Controllers\Controller;
use App\Models\ErrorEvent;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CheckoutException;
use App\Services\Monitoring\ErrorMonitor;
use App\Services\Payment\PaymentManager;
use App\Services\PaymentProcessingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Payment entry, provider callback and the customer-facing result page.
 *
 * The callback never marks an order paid on the strength of the redirect
 * alone: PaymentProcessingService re-verifies with the provider before
 * settling, and the whole path is idempotent so a refreshed callback cannot
 * double-credit an order.
 */
class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentProcessingService $payments,
        private readonly PaymentManager $gateways,
    ) {}

    /** Send the customer to the gateway for a newly placed order. */
    public function initiate(Request $request, Order $order): RedirectResponse
    {
        $this->authoriseOrder($request, $order);

        if ($order->isPaid()) {
            return redirect()->route('payment.result', $order);
        }

        try {
            ['redirect_url' => $url] = $this->payments->initiate($order);
        } catch (CheckoutException $exception) {
            app(ErrorMonitor::class)->recordHandled(
                $exception,
                module: 'payments',
                severity: ErrorSeverity::Warning,
                source: ErrorEvent::SOURCE_PAYMENT,
            );

            return redirect()
                ->route('payment.result', $order)
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->away($url);
    }

    public function callback(Request $request, string $gateway): RedirectResponse
    {
        try {
            ['order' => $order] = $this->payments->handleCallback($gateway, $request->query());
        } catch (CheckoutException $exception) {
            Log::warning('Payment callback rejected', [
                'gateway' => $gateway,
                'reason' => $exception->getMessage(),
                'query' => array_keys($request->query()),
            ]);

            return redirect()
                ->route('cart.index')
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('payment.result', $order);
    }

    public function result(Request $request, Order $order): View
    {
        $this->authoriseOrder($request, $order);

        return view('checkout.result', [
            'order' => $order->load(['items', 'payments', 'shippingAddress']),
            'payment' => $order->latestPayment(),
        ]);
    }

    /**
     * Development-only stand-in for the bank's payment page. Registered only in
     * local/testing and only reachable for authorities the FakeGateway issued.
     */
    public function simulate(string $authority): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $payment = Payment::query()->where('authority', $authority)->where('provider', 'fake')->firstOrFail();

        return view('checkout.simulate', [
            'payment' => $payment,
            'order' => $payment->order,
            'approveUrl' => route('payment.fake.approve', ['authority' => $authority]),
            'cancelUrl' => route('payment.fake.cancel', ['authority' => $authority]),
        ]);
    }

    /**
     * Mimic the provider redirect. Both branches hand off to the real callback
     * so the verification and settlement path is the production one.
     */
    public function simulateOutcome(string $authority, string $status): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        return redirect()->route('payment.callback', [
            'gateway' => 'fake',
            'Authority' => $authority,
            'Status' => $status,
        ]);
    }

    /**
     * An order is visible to its owner, to a guest holding the matching order
     * number in session, and to staff.
     */
    private function authoriseOrder(Request $request, Order $order): void
    {
        $user = $request->user();

        if ($user !== null && ($user->isAdmin() || $order->user_id === $user->id)) {
            return;
        }

        $guestOrders = collect($request->session()->get('guest_orders', []))
            ->map(fn ($id) => (int) $id);

        if ($order->user_id === null && $guestOrders->contains($order->id)) {
            return;
        }

        abort(404);
    }
}
