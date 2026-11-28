<?php

namespace Database\Factories;

use App\Enums\OnboardingStage;
use App\Enums\OrderStatus;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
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
            'workshop_id' => Workshop::factory(),
            'order_id' => function (array $attributes): int {
                return Order::factory()->paid()->create([
                    'user_id' => $attributes['user_id'],
                    'workshop_id' => $attributes['workshop_id'],
                    'status' => OrderStatus::Paid,
                ])->id;
            },
            'workshop_group_id' => null,
            'onboarding_stage' => OnboardingStage::RegisteredPendingForm,
            'screening_submitted_at' => null,
            'group_assigned_at' => null,
            'recording_expires_at' => null,
        ];
    }

    /**
     * Indicate that screening has been submitted and is awaiting review.
     */
    public function underReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'onboarding_stage' => OnboardingStage::UnderReview,
            'screening_submitted_at' => now(),
        ]);
    }

    /**
     * Indicate that the parent has been matched to a cohort.
     */
    public function groupAssigned(): static
    {
        return $this->state(fn (array $attributes) => [
            'onboarding_stage' => OnboardingStage::GroupAssigned,
            'screening_submitted_at' => now()->subDay(),
            'group_assigned_at' => now(),
            'recording_expires_at' => now()->addDays(90),
        ]);
    }
}
