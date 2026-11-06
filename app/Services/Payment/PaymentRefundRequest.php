<?php

namespace App\Services\Payment;

final class PaymentRefundRequest
{
    public function __construct(
        public readonly string $authority,
        public readonly int $amount,
        public readonly ?string $reason = null,
    ) {}
}
