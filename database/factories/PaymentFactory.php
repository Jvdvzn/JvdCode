<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider' => 'zarinpal',
            'status' => PaymentStatus::Pending,
            'amount' => fake()->numberBetween(2, 20) * 1_000_000,
            'currency' => 'IRT',
            'authority' => 'A'.fake()->unique()->regexify('[A-Za-z0-9]{35}'),
            'ref_id' => null,
            'card_hash' => null,
            'card_pan' => null,
            'raw_response' => null,
            'failure_reason' => null,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Paid,
            'ref_id' => (string) fake()->unique()->numberBetween(100000000, 999999999),
            'card_hash' => fake()->sha256(),
            'card_pan' => fake()->numerify('603799##########'),
            'paid_at' => now()->subDay(),
        ]);
    }

    public function failed(string $reason = 'Payment declined'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Failed,
            'failure_reason' => $reason,
        ]);
    }
}
