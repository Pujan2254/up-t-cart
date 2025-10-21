<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class VariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'SKU-' . strtoupper(fake()->unique()->bothify('????-####')),
            'barcode' => fake()->ean13(),
            'title' => fake()->randomElement(['S', 'M', 'L', 'XL', 'レッド', 'ブルー', 'グリーン', 'デフォルト']),
            'price' => fake()->randomFloat(2, 1000, 50000),
            'weight_grams' => fake()->numberBetween(100, 5000),
            'options' => [
                'size' => fake()->randomElement(['S', 'M', 'L']),
                'color' => fake()->safeColorName(),
            ],
            'position' => 0,
        ];
    }
}
