<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'type' => $this->faker->randomElement(['IN', 'OUT']),
            'quantity' => $this->faker->numberBetween(1, 100),
            'price' => $this->faker->randomFloat(2, 0.01, 1000),
            'reference_number' => $this->faker->optional()->bothify('REF-?????-#####'),
            'user_id' => null,
            'notes' => $this->faker->optional()->sentence(),
            'lot_number' => $this->faker->optional()->bothify('LOT-?????-###'),
        ];
    }

    /**
     * Create an stock-in movement.
     */
    public function stockIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'IN',
            'quantity' => $this->faker->numberBetween(10, 200),
            'price' => $this->faker->randomFloat(2, 0.01, 1000),
        ]);
    }

    /**
     * Create a stock-out movement.
     */
    public function stockOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'OUT',
            'quantity' => $this->faker->numberBetween(1, 50),
            'price' => $this->faker->randomFloat(2, 0.01, 1000),
        ]);
    }

    /**
     * Create a movement by a specific user.
     */
    public function byUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Create a movement for a specific lot number.
     */
    public function forLot(string $lotNumber): static
    {
        return $this->state(fn (array $attributes) => [
            'lot_number' => $lotNumber,
        ]);
    }
}
