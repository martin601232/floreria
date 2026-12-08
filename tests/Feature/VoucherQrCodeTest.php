<?php

namespace Tests\Feature;

use App\Models\Voucher;
use App\Services\VoucherQrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherQrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_is_different_for_each_public_voucher_id(): void
    {
        $firstVoucher = Voucher::factory()->create();
        $secondVoucher = Voucher::factory()->create();
        $qrCode = app(VoucherQrCode::class);

        $firstQr = $qrCode->dataUri($firstVoucher->public_id);
        $secondQr = $qrCode->dataUri($secondVoucher->public_id);

        $this->assertNotSame($firstQr, $secondQr);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $firstQr);
    }
}
