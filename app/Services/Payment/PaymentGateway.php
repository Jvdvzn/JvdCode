<?php

namespace App\Services\Payment;

/**
 * Contract every payment provider must satisfy.
 *
 * Amounts crossing this boundary are always in Toman (the canonical internal
 * unit). Adapters are responsible for converting to whatever the provider
 * expects — see ZarinpalGateway, which sends IRT explicitly.
 */
interface PaymentGateway
{
    /**
     * Register the payment with the provider and obtain a redirect URL.
     *
     * @param  array{amount: int, description: string, callback_url: string, mobile?: ?string, email?: ?string, metadata?: array<string, mixed>}  $payload
     *
     * @throws PaymentException
     */
    public function request(array $payload): PaymentResult;

    /**
     * Confirm a payment server-side. This is the only method that may mark an
     * order as paid — a client-side redirect is never sufficient.
     *
     * @param  array{authority: string, amount: int}  $payload
     *
     * @throws PaymentException
     */
    public function verify(array $payload): PaymentResult;

    /** Provider identifier persisted on the payment row. */
    public function name(): string;

    /**
     * Whether this gateway is usable right now (credentials present, etc).
     * The storefront must not offer a gateway that cannot settle.
     */
    public function isConfigured(): bool;

    /** Human label for the checkout selector. */
    public function label(): string;

    /**
     * True when the gateway supports reversing a completed transaction
     * from inside the admin panel.
     */
    public function supportsRefund(): bool;

    /**
     * Reverse a settled payment. Only call for payments within the provider's
     * reversal window and after confirming the gateway's own requirements.
     *
     * @throws PaymentException
     */
    public function refund(PaymentRefundRequest $request): PaymentResult;
}
