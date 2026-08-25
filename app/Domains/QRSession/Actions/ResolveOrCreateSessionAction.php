<?php

namespace App\Domains\QrSession\Actions;

use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Models\QrSessionToken;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResolveOrCreateSessionAction
{
    public function __construct(
        private QrSessionRepositoryInterface $sessions,
        private CloseQrSessionAction $close,
    ) {}

    /**
     * Join the table's live session with a freshly minted token row, or open
     * a brand-new session when none is usable. Serialized per table via a
     * row lock taken inside the wrapping transaction.
     *
     * @return array{session: QrSession, rawToken: string}
     */
    public function execute(DiningTable $table, ?Request $request = null): array
    {
        return DB::transaction(function () use ($table, $request): array {
            $table = DiningTable::query()
                ->whereKey($table->id)
                ->lockForUpdate()
                ->firstOrFail();

            $latest = $this->sessions->latestSessionForTable($table->id);

            if ($latest !== null && $latest->status === QrSession::STATUS_ACTIVE) {
                if ($latest->isActive()) {
                    $rawToken = $this->mintToken($latest);

                    $table->update(['status' => 'occupied']);

                    return ['session' => $latest, 'rawToken' => $rawToken];
                }

                $this->close->expire($latest);
            }

            $session = $this->createSession($table, $request);

            return ['session' => $session, 'rawToken' => $this->mintToken($session)];
        });
    }

    private function createSession(DiningTable $table, ?Request $request): QrSession
    {
        $session = $this->sessions->create([
            'dining_table_id' => $table->id,
            'restaurant_id' => $table->restaurant_id,
            'branch_id' => $table->branch_id,
            'status' => QrSession::STATUS_ACTIVE,
            'party_size' => $request?->integer('party_size') ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() !== null ? Str::limit($request->userAgent(), 255) : null,
            'expires_at' => now()->addMinutes((int) config('rms.qr_session.ttl_minutes', 180)),
        ]);

        $table->update(['status' => 'occupied']);

        return $session;
    }

    private function mintToken(QrSession $session): string
    {
        $rawToken = Str::random(64);

        QrSessionToken::create([
            'qr_session_id' => $session->id,
            'token_hash' => hash('sha256', $rawToken),
        ]);

        return $rawToken;
    }
}
