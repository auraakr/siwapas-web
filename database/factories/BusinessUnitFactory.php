<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\BusinessUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessUnit>
 */
class BusinessUnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['id' => fake()->words(2, true), 'en' => fake()->words(2, true)],
            'description' => ['id' => fake()->sentence(), 'en' => fake()->sentence()],
            'sort_order' => 0,
            'is_published' => true,
        ];
    }
}
