<?php

namespace App\Domains\QrSession\Providers;

use App\Domains\QrSession\Repositories\EloquentQrSessionRepository;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class QRSessionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(QrSessionRepositoryInterface::class, EloquentQrSessionRepository::class);
    }

    public function boot(): void
    {
        RateLimiter::for('qr-scan', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip() ?: 'unknown');
        });
    }
}
