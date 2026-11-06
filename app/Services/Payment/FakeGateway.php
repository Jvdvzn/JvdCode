<?php

namespace App\Services\Payment;

/**
 * Development-only gateway.
 *
 * It performs NO network calls and marks nothing as paid on its own: the
 * callback still routes through the normal verify path, so the production
 * code path is exercised end to end. The "bank page" it returns lets a
 * developer confirm or cancel manually.
 *
 * This adapter is registered only when APP_ENV is local or testing, and is
 * never offered to customers in production.
 */
class FakeGateway implements PaymentGateway
{
    public const NAME = 'fake';

    /** Authorities this gateway will accept as paid. */
    private const APPROVED_PREFIX = 'FAKEAPPROVED';

    private const CANCELLED_PREFIX = 'FAKECANCELLED';

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'درگاه آزمایشی (فقط توسعه)';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function supportsRefund(): bool
    {
        return true;
    }

    public function request(array $payload): PaymentResult
    {
        $authority = self::APPROVED_PREFIX.substr(md5(uniqid((string) $payload['amount'], true)), 0, 20);

        return PaymentResult::redirect(
            $authority,
            route('payment.fake.show', ['authority' => $authority, 'amount' => $payload['amount']]),
            ['provider' => self::NAME, 'sandbox' => true],
        );
    }

    public function verify(array $payload): PaymentResult
    {
        $authority = (string) ($payload['authority'] ?? '');
        $amount = (int) ($payload['amount'] ?? 0);

        if (str_starts_with($authority, self::CANCELLED_PREFIX)) {
            return PaymentResult::failed('پرداخت توسط کاربر لغو شد.', 'cancelled', [], $authority);
        }

        if (! str_starts_with($authority, self::APPROVED_PREFIX)) {
            return PaymentResult::failed('تراکنش آزمایشی نامعتبر است.', 'invalid', [], $authority);
        }

        return PaymentResult::verified(
            authority: $authority,
            refId: 'TEST-'.substr($authority, -8),
            cardHash: 'fake-hash-'.substr($authority, -6),
            cardPan: '6037991234567890',
            raw: ['provider' => self::NAME, 'sandbox' => true, 'amount' => $amount],
        );
    }

    public function refund(PaymentRefundRequest $request): PaymentResult
    {
        return new PaymentResult(
            successful: true,
            authority: $request->authority,
            message: 'استرداد آزمایشی ثبت شد.',
            raw: ['provider' => self::NAME, 'sandbox' => true],
        );
    }

    /** Build the authority a "cancelled" payment would carry. */
    public static function cancelledAuthority(): string
    {
        return self::CANCELLED_PREFIX.str_repeat('0', 20);
    }
}
