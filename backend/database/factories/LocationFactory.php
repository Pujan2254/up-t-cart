<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => fake()->randomElement(['本社倉庫', '第二倉庫', '配送センター']),
            'address' => [
                'postal_code' => fake()->postcode(),
                'prefecture' => fake()->randomElement(['東京都', '大阪府', '愛知県']),
                'city' => fake()->city(),
                'address1' => fake()->streetAddress(),
            ],
            'is_default' => true,
        ];
    }
}
