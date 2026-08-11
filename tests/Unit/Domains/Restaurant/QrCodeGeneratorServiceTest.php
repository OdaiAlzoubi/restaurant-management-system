<?php

use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('writes a scannable png file for a table token', function () {
    Storage::fake('public');

    $table = new DiningTable(['qr_token' => Str::random(48)]);
    $service = app(QrCodeGeneratorService::class);

    $path = $service->generate($table);

    expect($path)->toBe('qr/'.$table->qr_token.'.png')
        ->and(Storage::disk('public')->exists($path))->toBeTrue()
        ->and(mime_content_type(Storage::disk('public')->path($path)))->toBe('image/png');
});
