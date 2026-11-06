<?php

namespace App\Services\Payment;

/**
 * Outcome of a gateway round-trip. Never carries secrets.
 */
final class PaymentResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $authority = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $refId = null,
        public readonly ?string $cardHash = null,
        public readonly ?string $cardPan = null,
        public readonly ?string $message = null,
        public readonly ?string $code = null,
        /** Provider response, logged but never trusted for control flow. */
        public readonly array $raw = [],
    ) {}

    public static function redirect(string $authority, string $url, array $raw = []): self
    {
        return new self(
            successful: true,
            authority: $authority,
            redirectUrl: $url,
            raw: $raw,
        );
    }

    public static function verified(
        string $authority,
        ?string $refId = null,
        ?string $cardHash = null,
        ?string $cardPan = null,
        array $raw = [],
    ): self {
        return new self(
            successful: true,
            authority: $authority,
            refId: $refId,
            cardHash: $cardHash,
            cardPan: $cardPan,
            raw: $raw,
        );
    }

    public static function failed(string $message, ?string $code = null, array $raw = [], ?string $authority = null): self
    {
        return new self(
            successful: false,
            authority: $authority,
            message: $message,
            code: $code,
            raw: $raw,
        );
    }
}
