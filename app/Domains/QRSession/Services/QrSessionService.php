<?php

namespace App\Domains\QrSession\Services;

use App\Domains\QrSession\Actions\StartQrSessionAction;
use App\Domains\QrSession\Actions\ValidateQrSessionAction;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QrSessionService
{
    public function __construct(
        private StartQrSessionAction $start,
        private ValidateQrSessionAction $validate,
    ) {}

    /**
     * Resolve a client's session: reuse a valid one or mint a new one.
     * Returns [session, rawToken].
     *
     * @return array{0: QrSession, 1: string}
     */
    public function open(DiningTable $table, ?string $clientToken, ?Request $request = null): array
    {
        if (is_string($clientToken) && $clientToken !== '') {
            $existing = $this->validate->validate($clientToken, $table->id);

            if ($existing !== null) {
                return [$existing, $clientToken];
            }
        }

        $raw = Str::random(64);
        $session = $this->start->start($table, $raw, $request);

        return [$session, $raw];
    }
}
