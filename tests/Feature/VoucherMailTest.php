<?php

namespace Tests\Feature;

use App\Jobs\SendVoucherEmail;
use App\Mail\VoucherMail;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VoucherMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_mail_contains_customer_discount_and_qr_url(): void
    {
        $voucher = Voucher::factory()->create();
        $voucher->customer->email = 'cliente@example.com';
        $voucher->customer->save();

        $mail = new VoucherMail($voucher);

        $mail->assertSeeInHtml($voucher->customer->name);
        $mail->assertSeeInHtml((string) rtrim(rtrim($voucher->campaign->discount_percentage, '0'), '.').'%');
        $mail->assertSeeInHtml('/v/'.$voucher->public_id);
        $mail->assertSeeInHtml('cid:voucher-'.$voucher->public_id.'@flora.local');
    }

    public function test_job_sends_to_customer_and_records_email_sent_at(): void
    {
        Mail::fake();
        config(['mail.default' => 'smtp']);

        $voucher = Voucher::factory()->create();
        $voucher->customer->email = 'cliente@example.com';
        $voucher->customer->save();

        (new SendVoucherEmail($voucher->id))->handle();

        Mail::assertSent(VoucherMail::class, function (VoucherMail $mail) use ($voucher): bool {
            return $mail->hasTo('cliente@example.com')
                && $mail->voucher->public_id === $voucher->public_id;
        });

        $this->assertNotNull($voucher->fresh()->email_sent_at);
    }
}
