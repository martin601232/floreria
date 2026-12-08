<?php

namespace App\Jobs;

use App\Mail\VoucherMail;
use App\Models\Voucher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendVoucherEmail implements ShouldBeUnique, ShouldQueue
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

        if ($voucher === null || $voucher->email_sent_at !== null) {
            return;
        }

        $email = $voucher->customer->email;

        if ($email === null) {
            return;
        }

        if (config('mail.default') !== 'smtp') {
            throw new RuntimeException('El envío requiere configurar el transport SMTP de Proton Mail Bridge.');
        }

        Mail::to($email)->send(new VoucherMail($voucher));

        $voucher->update(['email_sent_at' => now()]);
    }
}
