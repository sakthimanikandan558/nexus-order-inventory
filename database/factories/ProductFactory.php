<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'code' => fake()->unique()->bothify('PRD-########'),
            'unit_price' => fake()->randomFloat(2, 10, 2000),
            'tax_percentage' => fake()->randomElement([
                0, 5, 8, 12, 18,
            ]),
            'stock_on_hand' => fake()->numberBetween(0, 100),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => [
            'stock_on_hand' => 0,
        ]);
    }
}