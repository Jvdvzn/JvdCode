<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->randomElement([
            'عینک آفتابی', 'عینک طبی', 'فریم طبی', 'لنز رنگی',
            'اکسسوری', 'کودک', 'ورزشی', 'کلاسیک',
        ]);

        $suffix = (string) fake()->unique()->numberBetween(100_000, 999_999);

        return [
            'name' => $name.' '.$suffix,
            'slug' => 'category-'.$suffix,
            'description' => fake()->optional(0.7)->sentence(10),
            'image' => null,
            'icon' => null,
            'parent_id' => null,
            'position' => fake()->numberBetween(1, 50),
            'is_active' => true,
            'meta_title' => $name.' | '.config('app.name'),
            'meta_description' => fake()->optional(0.6)->sentence(12),
        ];
    }

    public function subcategory(Category $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
