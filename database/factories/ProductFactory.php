<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        // A short unique suffix keeps the name distinct for catalogs with more
        // rows than the base name list, while staying readable in assertions.
        $name = fake()->randomElement([
            'عینک آفتابی کلاسیک خلبانی',
            'عینک طبی فریم فلزی',
            'عینک آفتابی گرد وینتیج',
            'عینک طبی ری اکتیو مشکی',
            'عینک آفتابی کوهستانی پلاریزه',
            'فریم طبی استوانه‌ای سبک',
            'عینک آفتابی مربعی چرمی',
            'عینک طبی بی‌فریم',
        ]);

        $suffix = (string) fake()->unique()->numberBetween(100_000, 999_999);

        $price = fake()->randomElement([
            1_850_000, 2_400_000, 3_200_000, 4_750_000,
            6_900_000, 9_500_000, 12_800_000, 18_500_000,
        ]);

        $onSale = fake()->boolean(35);

        return [
            'name' => $name.' '.$suffix,
            'slug' => 'product-'.$suffix,
            'sku' => 'AK-'.fake()->unique()->numerify('######'),
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'collection_id' => null,
            'short_description' => fake()->optional(0.7)->sentence(12),
            'description' => fake()->optional(0.8)->paragraph(4),
            'price' => $price,
            'compare_at_price' => $onSale ? (int) round($price * fake()->randomFloat(2, 1.15, 1.45)) : null,
            'gender' => fake()->randomElement(['unisex', 'men', 'women']),
            'frame_shape' => fake()->optional(0.7)->randomElement(['گرد', 'مربعی', 'خلبانی', 'مستطیلی', 'کلاب', 'پروانه‌ای']),
            'frame_material' => fake()->optional(0.7)->randomElement(['استات', 'فلز', 'تیتانیوم', 'ترکیبی', 'اکریلیک']),
            'lens_type' => fake()->optional(0.7)->randomElement(['پلاریزه', 'آینه‌ای', 'UV400', 'طبی', 'پلاریزه آینه‌ای']),
            'stock' => 0, // variant products keep stock on variants
            'low_stock_threshold' => 5,
            'is_active' => true,
            'is_featured' => fake()->boolean(20),
            'is_new' => fake()->boolean(25),
            'is_best_seller' => fake()->boolean(15),
            'rating_avg' => 0,
            'rating_count' => 0,
            'sales_count' => fake()->numberBetween(0, 120),
            'view_count' => fake()->numberBetween(0, 4000),
            'meta_title' => $name.' | '.config('app.name'),
            'meta_description' => fake()->optional(0.6)->sentence(14),
            'search_text' => null,
            'published_at' => now()->subDays(fake()->numberBetween(0, 90)),
        ];
    }

    /** A simple, variant-less product that stocks at product level. */
    public function simple(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => fake()->numberBetween(3, 40),
            'is_featured' => false,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
            'published_at' => null,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
