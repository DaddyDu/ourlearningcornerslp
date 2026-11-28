<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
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
            'reference_number' => 'OLC-'.fake()->unique()->numerify('######'),
            'amount' => fake()->randomFloat(2, 1500, 4500),
            'currency' => 'PHP',
            'payment_method' => PaymentMethod::Gcash,
            'gateway_transaction_id' => null,
            'status' => OrderStatus::Pending,
            'paid_at' => null,
        ];
    }

    /**
     * Indicate that the order has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
            'gateway_transaction_id' => 'demo_'.fake()->unique()->bothify('????????'),
        ]);
    }
}
