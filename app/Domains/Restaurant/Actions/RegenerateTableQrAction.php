<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Events\TableQrRegenerated;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;

class RegenerateTableQrAction
{
    public function regenerate(DiningTable $table, ?User $actor = null): string
    {
        $previousTokenHash = hash('sha256', $table->qr_token);

        $token = (new TableQrTokenGenerator)->generateUnique(function (string $token) use ($table): void {
            $table->forceFill(['qr_token' => $token, 'qr_image_path' => null])->save();
        });

        Event::dispatch(new TableQrRegenerated(
            $table->fresh() ?? $table,
            $actor ?? Auth::user(),
            $previousTokenHash,
        ));

        return $token;
    }
}
