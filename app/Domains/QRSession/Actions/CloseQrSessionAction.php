<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use App\Domains\QrSession\Support\QrSessionStateMachine;

class CloseQrSessionAction
{
    public function __construct(
        private QrSessionRepositoryInterface $sessions,
        private QrSessionStateMachine $stateMachine,
    ) {
    }

    public function close(QrSession $session): QrSession
    {
        if ($session->status === QrSession::STATUS_ACTIVE) {
            $this->stateMachine->transition($session->status, QrSession::STATUS_CLOSED);
        }

        return $this->sessions->update($session, [
            'status' => QrSession::STATUS_CLOSED,
            'closed_at' => now(),
        ]);
    }

    public function expire(QrSession $session): QrSession
    {
        if ($session->status === QrSession::STATUS_ACTIVE) {
            $this->stateMachine->transition($session->status, QrSession::STATUS_EXPIRED);
        }

        return $this->sessions->update($session, [
            'status' => QrSession::STATUS_EXPIRED,
        ]);
    }
}