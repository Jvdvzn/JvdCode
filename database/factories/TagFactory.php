<?php

namespace Database\Factories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $suffix = (string) fake()->unique()->numberBetween(1000, 99999);

        return [
            'name' => 'برچسب '.$suffix,
            'slug' => 'tag-'.$suffix,
        ];
    }
}
