<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\ScreeningResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScreeningResponse>
 */
class ScreeningResponseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory()->underReview(),
            'answers' => [
                ['question_id' => 1, 'value' => fake()->name()],
            ],
            'admin_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
