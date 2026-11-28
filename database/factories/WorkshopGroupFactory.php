<?php

namespace Database\Factories;

use App\Models\Workshop;
use App\Models\WorkshopGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopGroup>
 */
class WorkshopGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workshop_id' => Workshop::factory(),
            'name' => fake()->randomElement([
                'Nonconversant Group',
                'Early Communicators',
                'Phrase Users',
            ]),
            'capacity' => 8,
        ];
    }
}
