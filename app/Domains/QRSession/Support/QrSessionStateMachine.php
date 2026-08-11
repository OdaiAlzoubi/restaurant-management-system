<?php

namespace App\Domains\QrSession\Support;

use App\Shared\Support\AbstractStateMachine;

class QrSessionStateMachine extends AbstractStateMachine
{
    protected array $allowedTransitions = [
        'active' => ['expired', 'closed'],
    ];

    protected function apply(string $from, string $to): void
    {
        // Attribute bookkeeping is owned by the actions (closed_at / saves).
    }
}
