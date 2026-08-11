<?php

namespace App\Domains\Payment\Providers;

use App\Domains\Payment\Events\PaymentCompleted;
use App\Domains\Payment\Listeners\CloseQrSessionOnPayment;
use App\Domains\Payment\Listeners\FinalizeOrderOnPayment;
use App\Domains\Payment\Listeners\LogPaymentAuditListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(PaymentCompleted::class, CloseQrSessionOnPayment::class);
        Event::listen(PaymentCompleted::class, FinalizeOrderOnPayment::class);
        Event::listen(PaymentCompleted::class, LogPaymentAuditListener::class);
    }
}
