<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->randomElement([
            'Ray-Ban', 'Oakley', 'Persol', 'Oliver Peoples', 'Lindberg',
            'Gucci', 'Prada', 'Tom Ford', 'Maui Jim', 'Etnia Barcelona',
        ]);

        $suffix = (string) fake()->unique()->numberBetween(100_000, 999_999);

        return [
            'name' => $name.' '.$suffix,
            'slug' => 'brand-'.$suffix,
            'description' => fake()->optional(0.6)->sentence(12),
            'logo' => null,
            'website' => fake()->optional(0.4)->url(),
            'is_active' => true,
            'position' => fake()->numberBetween(1, 30),
        ];
    }
}
