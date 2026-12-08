<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoucherScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_token_qr_still_resolves_a_voucher(): void
    {
        $voucher = Voucher::factory()->create();
        $response = $this->get('/v/'.$voucher->token);

        $response->assertOk();
        $this->assertNull($voucher->fresh()->redeemed_at);
    }

    public function test_public_voucher_id_resolves_the_status_page(): void
    {
        $voucher = Voucher::factory()->create();
        $voucher->public_id = (string) Str::uuid();
        $voucher->save();

        $response = $this->get('/v/'.$voucher->public_id);

        $response->assertOk();
        $response->assertSee('Voucher disponible');
        $this->assertNull($voucher->fresh()->redeemed_at);
    }

    public function test_guest_cannot_redeem_a_voucher(): void
    {
        $voucher = Voucher::factory()->create();
        $token = $voucher->token;

        $response = $this->post('/v/'.$token.'/redeem');

        $response->assertRedirect('/login');
        $this->assertNull($voucher->fresh()->redeemed_at);
    }

    public function test_staff_can_open_the_qr_reader_page(): void
    {
        $staff = User::factory()->create();

        $response = $this->actingAs($staff)->get('/scanner');

        $response->assertOk();
        $response->assertSee('Escanear QR');
        $response->assertSee('Abrir cámara');
        $response->assertSee('Código del voucher');
    }

    public function test_guest_cannot_open_the_qr_reader_page(): void
    {
        $response = $this->get('/scanner');

        $response->assertRedirect('/login');
    }
}
