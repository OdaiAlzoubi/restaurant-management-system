<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Events\TableQrRegenerated;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Repositories\TableRepositoryInterface;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RegenerateTableQrAction
{
    public function __construct(
        private TableRepositoryInterface $tables,
        private QrCodeGeneratorService $qrGenerator,
    ) {
    }

    public function regenerate(DiningTable $table): string
    {
        do {
            $token = Str::random(48);
        } while ($this->tables->existsQrToken($token));

        $newPath = $this->qrGenerator->generate(new DiningTable(['qr_token' => $token]));
        $oldPath = $table->qr_image_path;

        $this->tables->update($table, ['qr_token' => $token, 'qr_image_path' => $newPath]);

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        Event::dispatch(new TableQrRegenerated($table->refresh()));

        return $token;
    }
}