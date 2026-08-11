<?php

namespace App\Domains\Orders\Listeners;

use App\Domains\Orders\Events\OrderPlaced;
use Illuminate\Support\Facades\Log;

class NotifyKitchenListener
{
    public function handle(OrderPlaced $event): void
    {
        Log::channel('stack')->info('Kitchen notification: new order to prepare.', [
            'order_number' => $event->order->order_number,
            'table_id' => $event->order->dining_table_id,
        ]);
    }
}
