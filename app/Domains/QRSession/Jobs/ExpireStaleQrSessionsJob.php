<?php

namespace App\Domains\QrSession\Jobs;

use App\Domains\QrSession\Actions\CloseQrSessionAction;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Schema;

class ExpireStaleQrSessionsJob implements ShouldQueue
{
    use Queueable;

    public function handle(
        QrSessionRepositoryInterface $sessions,
        CloseQrSessionAction $close,
    ): void {
        foreach ($sessions->expiredActiveSessions() as $session) {
            $close->expire($session);

            $table = $session->table()->first();

            if ($table === null) {
                continue;
            }

            if (Schema::hasTable('orders') && $table->hasActiveOrders()) {
                continue;
            }

            $table->update(['status' => 'available']);
        }
    }
}
