<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    protected $model = Article::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = 'مقاله آزمایشی '.fake()->unique()->numberBetween(1000, 99999);

        return [
            'article_category_id' => ArticleCategory::factory(),
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'excerpt' => fake()->sentence(12),
            'body' => '<p>'.fake()->paragraph(6).'</p><h2>'.fake()->sentence(4).'</h2><p>'.fake()->paragraph(5).'</p>',
            'sections' => [],
            'featured_image' => null,
            'template' => 'standard',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'is_featured' => false,
            'view_count' => fake()->numberBetween(0, 400),
            'reading_minutes' => 2,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => Article::STATUS_DRAFT,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => [
            'status' => Article::STATUS_SCHEDULED,
            'published_at' => now()->addWeek(),
        ]);
    }
}
