<?php

namespace Database\Factories;

use App\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'code' => strtoupper(fake()->unique()->bothify('COUPON-####')),
            'discount_type' => fake()->randomElement(['percentage', 'fixed', 'free_shipping']),
            'discount_value' => fake()->randomFloat(2, 5, 20),
            'min_purchase_amount' => fake()->randomElement([0, 3000, 5000, 10000]),
            'usage_limit' => fake()->randomElement([null, 100, 500]),
            'usage_count' => 0,
            'valid_from' => now(),
            'valid_until' => now()->addMonths(3),
            'conditions' => null,
        ];
    }
}
