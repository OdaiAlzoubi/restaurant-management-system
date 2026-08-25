<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\Events\QrSessionClosed;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use App\Domains\QrSession\Support\QrSessionStateMachine;
use App\Shared\Models\User;

class CloseQrSessionAction
{
    public function __construct(
        private QrSessionRepositoryInterface $sessions,
        private QrSessionStateMachine $stateMachine,
    ) {}

    public function close(QrSession $session, ?User $closedBy = null): QrSession
    {
        if ($session->status !== QrSession::STATUS_ACTIVE) {
            return $session;
        }

        $this->stateMachine->transition($session->status->value, QrSession::STATUS_CLOSED->value);

        $closed = $this->sessions->update($session, [
            'status' => QrSession::STATUS_CLOSED,
            'closed_at' => now(),
            'closed_by_user_id' => $closedBy?->id,
        ]);

        QrSessionClosed::dispatch($closed, $closedBy?->id);

        return $closed;
    }

    public function expire(QrSession $session): QrSession
    {
        if ($session->status === QrSession::STATUS_ACTIVE) {
            $this->stateMachine->transition($session->status->value, QrSession::STATUS_EXPIRED->value);
        }

        return $this->sessions->update($session, [
            'status' => QrSession::STATUS_EXPIRED,
        ]);
    }
}
