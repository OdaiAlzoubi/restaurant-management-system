<?php

namespace App\Domains\QrSession\Events;

use App\Domains\QrSession\Models\QrSession;
use Illuminate\Foundation\Events\Dispatchable;

class QrSessionClosed
{
    use Dispatchable;

    public function __construct(
        public readonly QrSession $session,
        public readonly ?int $closedByUserId,
    ) {}
}
