<?php

namespace App\Domains\QrSession\Providers;

use App\Domains\QrSession\Events\QrSessionClosed;
use App\Domains\QrSession\Listeners\LogQrSessionActivity;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Policies\QrSessionPolicy;
use App\Domains\QrSession\Repositories\EloquentQrSessionRepository;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use App\Domains\QrSession\Services\QrSessionContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class QRSessionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(QrSessionRepositoryInterface::class, EloquentQrSessionRepository::class);
        $this->app->scoped(QrSessionContext::class);
    }

    public function boot(): void
    {
        Gate::policy(QrSession::class, QrSessionPolicy::class);

        Event::listen(QrSessionClosed::class, LogQrSessionActivity::class);

        RateLimiter::for('qr-scan', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip() ?: 'unknown');
        });
    }
}
