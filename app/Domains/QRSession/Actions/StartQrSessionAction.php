<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StartQrSessionAction
{
    public function __construct(private QrSessionRepositoryInterface $sessions)
    {
    }

    /**
     * Create a brand-new session for a table, storing the token hashed at
     * rest. The caller keeps the raw token for the client cookie.
     */
    public function start(DiningTable $table, string $rawToken, ?Request $request = null): QrSession
    {
        $session = $this->sessions->create([
            'dining_table_id' => $table->id,
            'session_token' => hash('sha256', $rawToken),
            'status' => QrSession::STATUS_ACTIVE,
            'party_size' => $request?->integer('party_size') ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() !== null ? Str::limit($request->userAgent(), 255) : null,
            'expires_at' => now()->addMinutes((int) config('rms.qr_session_ttl_minutes', 180)),
        ]);

        $table->update(['status' => 'occupied']);

        return $session;
    }
}