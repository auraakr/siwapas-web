<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\BookableResource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookableResource>
 */
class BookableResourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => ['id' => fake()->words(2, true), 'en' => fake()->words(2, true)],
            'is_active' => true,
        ];
    }
}
