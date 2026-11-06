<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'AK-V-'.fake()->unique()->numerify('#######'),
            'name' => fake()->randomElement(['مشکی', 'قهوه‌ای', 'سرمه‌ای', 'طلایی', 'نقره‌ای']),
            'price' => null, // inherits product price
            'compare_at_price' => null,
            'barcode' => fake()->optional(0.5)->ean13(),
            'stock' => fake()->numberBetween(0, 30),
            'is_active' => true,
            'position' => fake()->numberBetween(1, 10),
        ];
    }

    public function inStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => fake()->numberBetween(5, 40),
        ]);
    }

    public function soldOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
