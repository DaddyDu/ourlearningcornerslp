<?php

namespace Database\Factories;

use App\Models\Workshop;
use App\Models\WorkshopSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopSession>
 */
class WorkshopSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 21))->startOfHour();

        return [
            'workshop_id' => Workshop::factory(),
            'workshop_group_id' => null,
            'session_number' => fake()->numberBetween(1, 6),
            'title' => 'Session '.fake()->numberBetween(1, 6),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(90),
            'join_opens_minutes_before' => 60,
            'meeting_url' => null,
            'recording_url' => null,
            'recording_available_at' => null,
        ];
    }
}
