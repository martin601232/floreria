<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Voucher;
use App\Models\VoucherCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $token = Str::random(64);

        return [
            'voucher_campaign_id' => VoucherCampaign::factory(),
            'customer_id' => Customer::factory(),
            'public_id' => (string) Str::uuid(),
            'token' => $token,
            'token_hash' => hash('sha256', $token),
            'redeemed_at' => null,
            'redeemed_by_user_id' => null,
        ];
    }
}
