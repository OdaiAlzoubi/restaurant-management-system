<?php

namespace App\Domains\QrSession\Http\Controllers;

use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Services\QrSessionService;
use App\Domains\Restaurant\Models\DiningTable;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class QrScanController extends Controller
{
    public function __construct(private QrSessionService $sessions) {}

    public function scan(string $qrToken): Response
    {
        $table = DiningTable::query()
            ->where('qr_token', $qrToken)
            ->where('status', '!=', 'inactive')
            ->first();

        if ($table === null) {
            abort(404);
        }

        [$session, $rawToken] = $this->sessions->open(
            $table,
            request()->cookie(QrSession::SESSION_COOKIE),
            request(),
        );

        return response()
            ->redirectToRoute('menu.public', ['branch' => $table->branch_id])
            ->cookie($this->makeSessionCookie($rawToken));
    }

    public function expired()
    {
        return view('session.expired');
    }

    private function makeSessionCookie(string $rawToken)
    {
        return Cookie::make(
            QrSession::SESSION_COOKIE,
            $rawToken,
            minutes: 43200,
            httpOnly: true,
            sameSite: 'lax',
            secure: config('app.env') === 'production',
        );
    }
}
