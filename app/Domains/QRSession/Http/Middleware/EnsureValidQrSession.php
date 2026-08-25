<?php

namespace App\Domains\QrSession\Http\Middleware;

use App\Domains\QrSession\Actions\ValidateQrSessionAction;
use App\Domains\QrSession\Exceptions\InvalidQrSessionException;
use App\Domains\QrSession\Exceptions\QrSessionClosedException;
use App\Domains\QrSession\Exceptions\QrSessionExpiredException;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Services\QrSessionContext;
use App\Domains\Restaurant\Models\DiningTable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidQrSession
{
    public function __construct(
        private ValidateQrSessionAction $validate,
        private QrSessionContext $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(QrSession::SESSION_COOKIE);

        if (! is_string($token) || $token === '') {
            return response()->view('customer.session-expired');
        }

        try {
            $session = $this->validate->execute($token);
        } catch (InvalidQrSessionException|QrSessionExpiredException) {
            return response()->view('customer.session-expired');
        } catch (QrSessionClosedException) {
            return response()->view('customer.session-closed');
        }

        $routeTable = $request->route('table');

        if ($routeTable !== null) {
            $tableId = $routeTable instanceof DiningTable
                ? $routeTable->id
                : (int) $routeTable;

            if ($session->dining_table_id !== $tableId) {
                return response()->view('customer.session-expired');
            }
        }

        $this->context->set($session);

        $this->touchLastActivity($session);

        return $next($request);
    }

    private function touchLastActivity(QrSession $session): void
    {
        if ($session->last_activity_at !== null
            && $session->last_activity_at->gt(now()->subMinutes(5))) {
            return;
        }

        $session->update(['last_activity_at' => now()]);
    }
}
