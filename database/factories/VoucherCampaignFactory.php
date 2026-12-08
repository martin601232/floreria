<?php

namespace Database\Factories;

use App\Models\VoucherCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoucherCampaign>
 */
class VoucherCampaignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'discount_percentage' => fake()->numberBetween(5, 50),
        ];
    }
}
