<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku'            => strtoupper($this->faker->unique()->bothify('???-###')),
            'name'           => $this->faker->words(3, true),
            'description'    => $this->faker->sentence(),
            'price'          => $this->faker->randomFloat(2, 10, 999),
            'stock_quantity' => $this->faker->numberBetween(0, 100),
            'is_active'      => true,
        ];
    }
}
