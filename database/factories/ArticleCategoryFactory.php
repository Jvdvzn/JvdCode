<?php

namespace Database\Factories;

use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleCategory>
 */
class ArticleCategoryFactory extends Factory
{
    protected $model = ArticleCategory::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $suffix = (string) fake()->unique()->numberBetween(1000, 99999);

        return [
            'name' => 'دسته مجله '.$suffix,
            'slug' => 'blog-category-'.$suffix,
            'parent_id' => null,
            'description' => fake()->sentence(10),
            'position' => fake()->numberBetween(1, 20),
            'is_active' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
