<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $percentage = fake()->randomElement([5, 10, 15, 20, 25]);

        return [
            'code' => strtoupper(Str::random(8)),
            'description' => fake()->sentence(8),
            'type' => CouponType::Percentage,
            'value' => $percentage,
            'min_order_amount' => fake()->randomElement([0, 1_000_000, 3_000_000, 5_000_000]),
            'max_discount_amount' => fake()->optional(0.5)->randomElement([500_000, 1_000_000, 2_000_000]),
            'usage_limit' => fake()->optional(0.6)->numberBetween(10, 500),
            'per_user_limit' => fake()->numberBetween(1, 3),
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->addMonth(),
            'is_active' => true,
        ];
    }

    public function fixed(int $amount): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => CouponType::Fixed,
            'value' => $amount,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subMonth(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
