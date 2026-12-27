<?php

namespace Database\Factories;

use App\Domain\Content\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'origin' => fake()->city(),
            'quote' => ['id' => fake()->sentence(12), 'en' => fake()->sentence(12)],
            'rating' => fake()->numberBetween(4, 5),
            'sort_order' => 0,
            'is_published' => true,
        ];
    }
}
