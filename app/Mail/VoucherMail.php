<?php

namespace App\Mail;

use App\Models\Voucher;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Mime\Part\DataPart;

class VoucherMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $qrCid;

    public function __construct(public Voucher $voucher)
    {
        $this->qrCid = 'voucher-'.$voucher->public_id.'@flora.local';

        $qrCode = new QrCode(
            data: $voucher->public_id,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 300,
            margin: 10,
        );
        $png = (new PngWriter)->write($qrCode)->getString();

        $this->withSymfonyMessage(function ($message) use ($png): void {
            $message->addPart(
                (new DataPart($png, 'voucher-qr.png', 'image/png'))
                    ->setContentId($this->qrCid)
                    ->asInline()
            );
        });
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu voucher de '.$this->voucher->campaign->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.voucher',
            with: [
                'customerName' => $this->voucher->customer->name,
                'campaignName' => $this->voucher->campaign->name,
                'discountPercentage' => rtrim(rtrim($this->voucher->campaign->discount_percentage, '0'), '.'),
                'voucherUrl' => route('vouchers.scan', ['code' => $this->voucher->public_id]),
                'qrCid' => $this->qrCid,
            ],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        $qrCode = new QrCode(
            data: $this->voucher->public_id,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 300,
            margin: 10,
        );
        $svg = (new SvgWriter)->write($qrCode)->getString();

        return [
            Attachment::fromData(fn (): string => $svg, 'voucher-'.$this->voucher->public_id.'.svg')
                ->withMime('image/svg+xml'),
        ];
    }
}
