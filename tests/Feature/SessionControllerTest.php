<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_login_returns_to_the_scanned_voucher(): void
    {
        $staff = User::factory()->create(['password' => 'correct-horse-battery']);
        $voucher = Voucher::factory()->create();
        $scanUrl = route('vouchers.scan', ['code' => $voucher->token]);

        $this->get($scanUrl)->assertOk();
        $response = $this->post(route('login.store'), [
            'email' => $staff->email,
            'password' => 'correct-horse-battery',
        ]);

        $response->assertRedirect($scanUrl);
        $this->assertAuthenticatedAs($staff);
    }

    public function test_invalid_password_does_not_authenticate_staff(): void
    {
        $staff = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $staff->email,
            'password' => 'incorrect-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
