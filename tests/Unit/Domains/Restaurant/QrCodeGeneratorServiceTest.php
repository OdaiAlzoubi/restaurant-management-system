<?php

use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

function rmsUnitQrTable(): DiningTable
{
    $table = new DiningTable;
    $table->forceFill([
        'id' => 9001,
        'restaurant_id' => 1,
        'branch_id' => 1,
        'qr_token' => 'unit-token-'.Str::random(36),
    ]);

    return $table;
}

it('builds the public qr url from the table token', function () {
    $table = rmsUnitQrTable();
    $service = app(QrCodeGeneratorService::class);

    expect($service->urlFor($table))
        ->toBe(rtrim((string) config('app.url'), '/').'/'.config('rms.qr.public_route_prefix').'/'.$table->qr_token)
        ->and($service->urlFor($table))->toEndWith('/qr/'.$table->qr_token);
});

it('renders an svg preview without writing any file', function () {
    Storage::fake('public');

    $before = count(Storage::disk('public')->allFiles('qr'));
    $svg = app(QrCodeGeneratorService::class)->previewSvg(rmsUnitQrTable());

    expect($svg)->toBeString()
        ->and($svg)->toStartWith('<svg')
        ->and(count(Storage::disk('public')->allFiles('qr')))->toBe($before);
});

it('streams a png download with attachment headers and writes nothing to disk', function () {
    Storage::fake('public');

    $before = count(Storage::disk('public')->allFiles('qr'));
    $response = app(QrCodeGeneratorService::class)->downloadPng(rmsUnitQrTable());

    expect($response)->toBeInstanceOf(StreamedResponse::class)
        ->and($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($response->headers->get('Content-Disposition'))->toContain('table-9001.png')
        ->and(count(Storage::disk('public')->allFiles('qr')))->toBe($before);
});
