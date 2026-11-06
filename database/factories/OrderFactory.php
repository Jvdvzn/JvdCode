<?php

namespace Database\Factories;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(2, 6) * 1_000_000 + fake()->numberBetween(0, 999_000);
        $shipping = fake()->randomElement([0, 350_000, 550_000]);
        $discount = fake()->boolean(25) ? (int) round($subtotal * 0.1) : 0;

        return [
            'number' => Order::generateNumber(),
            'user_id' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '09'.fake()->unique()->numerify('#########'),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'fulfillment_status' => FulfillmentStatus::Unfulfilled,
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'shipping_total' => $shipping,
            'grand_total' => max(0, $subtotal - $discount + $shipping),
            'coupon_id' => null,
            'coupon_code' => null,
            'shipping_method' => fake()->randomElement(['post', 'express', 'pickup']),
            'customer_note' => fake()->optional(0.3)->sentence(10),
            'internal_note' => null,
            'tracking_number' => null,
            'paid_at' => null,
            'shipped_at' => null,
            'delivered_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now()->subDay(),
        ]);
    }

    public function shipped(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Shipped,
            'payment_status' => PaymentStatus::Paid,
            'fulfillment_status' => FulfillmentStatus::Shipped,
            'paid_at' => now()->subDays(3),
            'shipped_at' => now()->subDay(),
            'tracking_number' => fake()->numerify('RR############IR'),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Delivered,
            'payment_status' => PaymentStatus::Paid,
            'fulfillment_status' => FulfillmentStatus::Delivered,
            'paid_at' => now()->subWeek(),
            'shipped_at' => now()->subDays(5),
            'delivered_at' => now()->subDays(2),
            'tracking_number' => fake()->numerify('RR############IR'),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Cancelled,
            'fulfillment_status' => FulfillmentStatus::Cancelled,
            'cancelled_at' => now()->subDays(2),
        ]);
    }

    /** Guest checkout: no account attached. */
    public function guest(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }
}
