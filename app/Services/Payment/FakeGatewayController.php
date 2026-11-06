<?php

namespace App\Services\Payment;

/**
 * The "bank page" a developer lands on when using FakeGateway.
 *
 * Kept out of the HTTP namespace so it can be swapped for a real provider
 * without touching routes that customers see.
 */
class FakeGatewayController
{
    /** @return array{approve: string, cancel: string} */
    public function links(string $authority, int $amount): array
    {
        return [
            'approve' => route('payment.fake.approve', ['authority' => $authority, 'amount' => $amount]),
            'cancel' => route('payment.fake.cancel', ['authority' => $authority, 'amount' => $amount]),
        ];
    }
}
