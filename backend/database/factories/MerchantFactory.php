<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MerchantFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'email' => fake()->unique()->safeEmail(),
            'status' => fake()->randomElement(['active', 'pending']),
            'settings' => [
                'timezone' => 'Asia/Tokyo',
                'currency' => 'JPY',
                'tax_rate' => 0.10,
            ],
        ];
    }
}
