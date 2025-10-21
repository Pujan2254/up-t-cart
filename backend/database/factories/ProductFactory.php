<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $basePrice = fake()->randomFloat(2, 1000, 50000);

        return [
            'merchant_id' => Merchant::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->paragraphs(3, true),
            'base_price' => $basePrice,
            'compare_at_price' => $basePrice * 1.2,
            'tax_class' => fake()->randomElement(['standard', 'reduced']),
            'status' => 'published',
            'metadata' => [
                'weight' => fake()->numberBetween(100, 5000),
                'origin' => fake()->randomElement(['日本', '中国', 'タイ']),
            ],
            'published_at' => now(),
        ];
    }
}
