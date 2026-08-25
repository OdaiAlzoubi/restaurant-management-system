<?php

namespace App\Domains\QrSession\Repositories;

use App\Domains\QrSession\Models\QrSession;
use Illuminate\Support\Collection;

class EloquentQrSessionRepository implements QrSessionRepositoryInterface
{
    public function find(int $id): ?QrSession
    {
        return QrSession::find($id);
    }

    public function findByTokenHash(string $tokenHash): ?QrSession
    {
        return QrSession::query()
            ->whereHas('tokens', fn ($query) => $query->where('token_hash', $tokenHash))
            ->latest('id')
            ->first();
    }

    public function latestSessionForTable(int $tableId): ?QrSession
    {
        return QrSession::query()
            ->where('dining_table_id', $tableId)
            ->latest('id')
            ->first();
    }

    public function findActiveForTable(int $tableId): ?QrSession
    {
        return QrSession::query()
            ->where('dining_table_id', $tableId)
            ->where('status', QrSession::STATUS_ACTIVE)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    public function create(array $attributes): QrSession
    {
        return QrSession::create($attributes);
    }

    public function update(QrSession $session, array $attributes): QrSession
    {
        $session->fill($attributes)->save();

        return $session->fresh();
    }

    public function activeSessionsOlderThan(int $tableId, \DateTimeInterface $boundary): ?QrSession
    {
        return QrSession::query()
            ->where('dining_table_id', $tableId)
            ->where('status', QrSession::STATUS_ACTIVE)
            ->where('expires_at', '>', $boundary)
            ->latest('id')
            ->first();
    }

    public function expiredActiveSessions(): Collection
    {
        return QrSession::query()
            ->where('status', QrSession::STATUS_ACTIVE)
            ->where('expires_at', '<=', now())
            ->get();
    }
}
