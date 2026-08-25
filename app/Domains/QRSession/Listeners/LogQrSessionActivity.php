<?php

namespace App\Domains\QrSession\Listeners;

use App\Domains\QrSession\Events\QrSessionClosed;
use Illuminate\Support\Facades\Log;

class LogQrSessionActivity
{
    public function handle(QrSessionClosed $event): void
    {
        Log::info('qr_session.closed', [
            'qr_session_id' => $event->session->id,
            'dining_table_id' => $event->session->dining_table_id,
            'branch_id' => $event->session->branch_id,
            'restaurant_id' => $event->session->restaurant_id,
            'closed_by_user_id' => $event->closedByUserId,
            'timestamp' => now()->toISOString(),
        ]);
    }
}
