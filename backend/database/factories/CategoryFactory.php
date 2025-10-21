<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $categories = [
            ['name' => '食品', 'slug' => 'food'],
            ['name' => '飲料', 'slug' => 'beverage'],
            ['name' => '雑貨', 'slug' => 'goods'],
            ['name' => '美容・健康', 'slug' => 'beauty-health'],
            ['name' => 'ファッション', 'slug' => 'fashion'],
        ];

        $category = fake()->randomElement($categories);

        return [
            'merchant_id' => Merchant::factory(),
            'name' => $category['name'],
            'slug' => $category['slug'] . '-' . Str::random(4),
            'parent_id' => null,
            'position' => fake()->numberBetween(0, 10),
        ];
    }
}
