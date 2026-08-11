<?php

namespace App\Domains\QrSession\Http\Middleware;

use App\Domains\QrSession\Actions\ValidateQrSessionAction;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidQrSession
{
    public function __construct(private ValidateQrSessionAction $validate) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(QrSession::SESSION_COOKIE);

        if (! is_string($token) || $token === '') {
            return $this->redirectToRescan();
        }

        $session = $this->validate->validate($token);

        if ($session === null) {
            return $this->redirectToRescan();
        }

        $routeTable = $request->route('table');

        if ($routeTable !== null) {
            $tableId = $routeTable instanceof DiningTable
                ? $routeTable->id
                : (int) $routeTable;

            if ($session->dining_table_id !== $tableId) {
                return $this->redirectToRescan();
            }
        }

        return $next($request);
    }

    private function redirectToRescan(): Response
    {
        return Redirect::route('session.expired');
    }
}
