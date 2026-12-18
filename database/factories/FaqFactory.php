<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question' => fake()->sentence().'?',
            'answer' => fake()->paragraph(),
            'category' => fake()->randomElement([
                'About Our Learning Corner',
                'Seminars, Workshops & Learning Materials',
                'Registration & Payment',
                'Accessing Your Learning Materials',
                'Live Online Workshop Information',
                'Technical Support',
            ]),
            'sort_order' => 1,
            'is_published' => true,
        ];
    }
}
