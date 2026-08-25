<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\Exceptions\InvalidQrSessionException;
use App\Domains\QrSession\Exceptions\QrSessionClosedException;
use App\Domains\QrSession\Exceptions\QrSessionExpiredException;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;

class ValidateQrSessionAction
{
    public function __construct(
        private QrSessionRepositoryInterface $sessions,
        private CloseQrSessionAction $close,
    ) {}

    /**
     * Resolve a raw client token to its session, lazily expiring a stale
     * active row on the way through.
     *
     * @throws InvalidQrSessionException|QrSessionExpiredException|QrSessionClosedException
     */
    public function execute(string $rawToken): QrSession
    {
        if ($rawToken === '') {
            throw new InvalidQrSessionException;
        }

        $session = $this->sessions->findByTokenHash(hash('sha256', $rawToken));

        if ($session === null) {
            throw new InvalidQrSessionException;
        }

        if ($session->status === QrSession::STATUS_CLOSED) {
            throw new QrSessionClosedException;
        }

        if ($session->status === QrSession::STATUS_EXPIRED) {
            throw new QrSessionExpiredException;
        }

        if (! $session->isActive()) {
            $this->close->expire($session);

            throw new QrSessionExpiredException;
        }

        return $session;
    }
}
