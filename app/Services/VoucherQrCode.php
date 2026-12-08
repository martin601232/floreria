<?php

namespace App\Services;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class VoucherQrCode
{
    public function dataUri(string $voucherId): string
    {
        $qrCode = new QrCode(
            data: $voucherId,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 280,
            margin: 10,
        );

        return (new SvgWriter)->write($qrCode)->getDataUri();
    }
}
