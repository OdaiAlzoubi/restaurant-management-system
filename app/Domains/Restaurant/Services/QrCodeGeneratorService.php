<?php

namespace App\Domains\Restaurant\Services;

use App\Domains\Restaurant\Models\DiningTable;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Storage;

class QrCodeGeneratorService
{
    private const DISK = 'public';

    private const SIZE = 512;

    private const MARGIN = 10;

    public function generate(DiningTable $table): string
    {
        $url = rtrim((string) config('app.url'), '/').'/qr/'.$table->qr_token;
        $path = 'qr/'.$table->qr_token.'.png';

        $qrCode = new QrCode($url, new Encoding('UTF-8'), ErrorCorrectionLevel::High, self::SIZE, self::MARGIN);
        $result = (new PngWriter())->write($qrCode);

        Storage::disk(self::DISK)->makeDirectory('qr');
        Storage::disk(self::DISK)->put($path, $result->getString());

        return $path;
    }
}