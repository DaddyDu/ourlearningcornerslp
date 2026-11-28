<?php

namespace Database\Factories;

use App\Enums\ScreeningFieldType;
use App\Models\ScreeningQuestion;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScreeningQuestion>
 */
class ScreeningQuestionFactory extends Factory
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
            'question_text' => fake()->sentence().'?',
            'field_type' => ScreeningFieldType::Text,
            'options' => null,
            'is_required' => true,
            'sort_order' => 1,
        ];
    }
}
