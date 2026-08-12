<?php

namespace App\Domains\Restaurant\Services;

use App\Domains\Restaurant\Models\DiningTable;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QrCodeGeneratorService
{
    public function urlFor(DiningTable $table): string
    {
        return rtrim((string) config('app.url'), '/')
            .'/'.config('rms.qr.public_route_prefix', 'qr')
            .'/'.$table->qr_token;
    }

    public function previewSvg(DiningTable $table): string
    {
        $result = (new SvgWriter)->write($this->buildQrCode($table), options: [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ]);

        return $result->getString();
    }

    public function downloadPng(DiningTable $table): StreamedResponse
    {
        $result = (new PngWriter)->write($this->buildQrCode($table));

        return new StreamedResponse(
            fn () => print ($result->getString()),
            200,
            [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'attachment; filename="table-'.$table->id.'.png"',
            ],
        );
    }

    private function buildQrCode(DiningTable $table): QrCode
    {
        return new QrCode(
            $this->urlFor($table),
            new Encoding('UTF-8'),
            ErrorCorrectionLevel::High,
            512,
            10,
        );
    }
}
