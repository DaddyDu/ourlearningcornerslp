<?php

namespace Database\Factories;

use App\Enums\LearningMaterialType;
use App\Models\LearningMaterial;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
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
            'workshop_group_id' => null,
            'type' => LearningMaterialType::Handout,
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'file_path' => 'handouts/'.fake()->uuid().'.pdf',
            'external_url' => null,
            'is_published' => true,
        ];
    }
}
