<?php

namespace App\Jobs;

use App\Models\Voucher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Kstmostofa\LaravelWhatsApp\Facades\WhatsApp;
use RuntimeException;

class SendVoucherWhatsApp implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public int $timeout = 120;

    public int $uniqueFor = 3600;

    public function __construct(public int $voucherId) {}

    public function uniqueId(): int
    {
        return $this->voucherId;
    }

    public function handle(): void
    {
        $voucher = Voucher::query()
            ->with(['campaign', 'customer'])
            ->find($this->voucherId);

        if ($voucher === null || $voucher->whatsapp_sent_at !== null) {
            return;
        }

        $templateName = (string) config('services.whatsapp.template_name');

        if (config('laravel-whatsapp.access_token') === null
            || config('laravel-whatsapp.phone_number_id') === null
            || $templateName === '') {
            throw new RuntimeException('Faltan WHATSAPP_ACCESS_TOKEN, WHATSAPP_PHONE_NUMBER_ID o WHATSAPP_TEMPLATE_NAME.');
        }

        $voucherUrl = route('vouchers.scan', ['code' => $voucher->public_id]);
        $discount = rtrim(rtrim($voucher->campaign->discount_percentage, '0'), '.');

        WhatsApp::messages()->sendTemplate(
            '+'.ltrim($voucher->customer->phone, '+'),
            $templateName,
            (string) config('services.whatsapp.template_language', 'es_AR'),
            [
                ['type' => 'body', 'parameters' => [
                    ['type' => 'text', 'text' => $voucher->customer->name],
                    ['type' => 'text', 'text' => $discount.'%'],
                    ['type' => 'text', 'text' => $voucherUrl],
                ]],
            ],
        );

        $voucher->update(['whatsapp_sent_at' => now()]);
    }
}
