<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherRedemptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_redeem_a_voucher_and_is_recorded(): void
    {
        $staff = User::factory()->create();
        $voucher = Voucher::factory()->create();
        $code = $voucher->public_id;

        $scanResponse = $this->actingAs($staff)->get("/v/{$code}");

        $scanResponse->assertOk();
        $scanResponse->assertSee('Voucher disponible');
        $scanResponse->assertSee('Confirmar canje');
        $scanResponse->assertSee('No canjear y volver');

        $response = $this->post("/v/{$code}/redeem");

        $response->assertRedirect("/v/{$code}");
        $voucher->refresh();
        $this->assertNotNull($voucher->redeemed_at);
        $this->assertSame($staff->id, $voucher->redeemed_by_user_id);
    }

    public function test_redeeming_a_used_voucher_does_not_change_its_original_record(): void
    {
        $originalStaff = User::factory()->create();
        $otherStaff = User::factory()->create();
        $redeemedAt = now()->subDay();
        $voucher = Voucher::factory()->create([
            'redeemed_at' => $redeemedAt,
            'redeemed_by_user_id' => $originalStaff->id,
        ]);
        $code = $voucher->public_id;

        $response = $this->actingAs($otherStaff)
            ->from("/v/{$code}")
            ->post("/v/{$code}/redeem");

        $response->assertRedirect("/v/{$code}");
        $response->assertSessionHasErrors('voucher');
        $voucher->refresh();
        $this->assertSame($originalStaff->id, $voucher->redeemed_by_user_id);
        $this->assertSame($redeemedAt->timestamp, $voucher->redeemed_at->timestamp);
    }

    public function test_redemption_without_a_staff_session_does_not_require_a_user_id(): void
    {
        $voucher = Voucher::factory()->create();
        $code = $voucher->public_id;

        $response = $this->withoutMiddleware(Authenticate::class)
            ->post("/v/{$code}/redeem");

        $response->assertRedirect("/v/{$code}");
        $voucher->refresh();
        $this->assertNotNull($voucher->redeemed_at);
        $this->assertNull($voucher->redeemed_by_user_id);
    }
}
