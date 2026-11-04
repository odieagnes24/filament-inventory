<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => $this->uniqueSlug($name),
            'description' => $this->faker->optional()->paragraph(),
        ];
    }

    /**
     * Indicate that the category is active.
     *
     * The categories table has no "active" column, so the generated
     * defaults are left untouched.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => []);
    }

    /**
     * Build a slug that stays unique even when the table already has rows.
     */
    private function uniqueSlug(string $name): string
    {
        return Str::slug($name).'-'.Str::lower(Str::random(8));
    }
}
