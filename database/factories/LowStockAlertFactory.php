<?php

namespace Database\Factories;

use App\Models\LowStockAlert;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LowStockAlert>
 */
class LowStockAlertFactory extends Factory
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
            'quantity' => $this->faker->numberBetween(0, 10),
            'reorder_level' => $this->faker->numberBetween(10, 50),
            'batch_lot' => $this->faker->optional()->bothify('LOT-?????-###'),
        ];
    }

    /**
     * Create an unresolved alert.
     */
    public function unresolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $this->faker->numberBetween(0, 5),
            'reorder_level' => $this->faker->numberBetween(10, 50),
            'resolved_at' => null,
        ]);
    }

    /**
     * Create a resolved alert.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $this->faker->numberBetween(10, 50),
            'reorder_level' => $this->faker->numberBetween(5, 20),
            'resolved_at' => now(),
        ]);
    }

    /**
     * Create an alert for a specific batch.
     */
    public function forBatch(string $batchLot): static
    {
        return $this->state(fn (array $attributes) => [
            'batch_lot' => $batchLot,
        ]);
    }
}
