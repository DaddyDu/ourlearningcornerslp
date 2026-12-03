<?php

namespace Database\Factories;

use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workshop>
 */
class WorkshopFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('###'),
            'subtitle' => fake()->sentence(),
            'category' => 'Live Online Parent Workshop',
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 1500, 4500),
            'currency' => 'PHP',
            'recording_access_days' => 90,
            'is_featured' => false,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the workshop is featured on the landing page.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the workshop is hidden from the catalog.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
