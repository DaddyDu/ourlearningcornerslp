<?php

namespace Database\Factories;

use App\Models\LearningMaterial;
use App\Models\SavedResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedResource>
 */
class SavedResourceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'learning_material_id' => LearningMaterial::factory(),
        ];
    }
}
