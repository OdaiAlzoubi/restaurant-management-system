<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;

class ValidateQrSessionAction
{
    public function __construct(private QrSessionRepositoryInterface $sessions)
    {
    }

    /**
     * Verify a client's raw token maps to an active, non-expired session.
     * When $tableId is given, the session must belong to exactly that table
     * (prevent replaying a Table A token against Table B routes).
     */
    public function validate(string $rawToken, ?int $tableId = null): ?QrSession
    {
        if ($rawToken === '') {
            return null;
        }

        $session = $this->sessions->findActive(hash('sha256', $rawToken));

        if ($session === null) {
            return null;
        }

        if ($tableId !== null && $session->dining_table_id !== $tableId) {
            return null;
        }

        return $session;
    }
}