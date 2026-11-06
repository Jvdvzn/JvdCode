<?php

namespace App\Services\Payment;

use RuntimeException;

/**
 * Raised when the provider rejects a request or is unreachable.
 * Carries a message safe to show to a customer.
 *
 * Note: the provider's own error code is stored as `providerCode`, not
 * `code` — Exception already owns `$code` (an int) and PHP forbids
 * redeclaring it with another type.
 */
class PaymentException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $providerCode = null,
        public readonly array $raw = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** A failure the customer can safely retry. */
    public function isRetryable(): bool
    {
        return in_array($this->providerCode, ['-12', '-52', null], true);
    }
}
