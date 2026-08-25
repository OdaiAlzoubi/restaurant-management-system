<?php

namespace App\Domains\QrSession\Repositories;

use App\Domains\QrSession\Models\QrSession;
use Illuminate\Support\Collection;

interface QrSessionRepositoryInterface
{
    public function find(int $id): ?QrSession;

    public function findByTokenHash(string $tokenHash): ?QrSession;

    public function latestSessionForTable(int $tableId): ?QrSession;

    public function findActiveForTable(int $tableId): ?QrSession;

    public function create(array $attributes): QrSession;

    public function update(QrSession $session, array $attributes): QrSession;

    public function activeSessionsOlderThan(int $tableId, \DateTimeInterface $boundary): ?QrSession;

    public function expiredActiveSessions(): Collection;
}
