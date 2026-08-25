<?php

namespace App\Domains\QrSession\Http\Controllers;

use App\Domains\QrSession\Actions\HandleQrScanAction;
use App\Domains\QrSession\Enums\QrScanResultStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class QrScanController extends Controller
{
    public function __construct(private HandleQrScanAction $scan) {}

    public function scan(Request $request, string $qrToken): Response
    {
        $result = $this->scan->execute($qrToken, $request->cookie(QrSession::SESSION_COOKIE), $request);

        if ($result->status !== QrScanResultStatus::SessionReady || $result->rawToken === null) {
            abort(404);
        }

        return response()
            ->redirectToRoute('customer.menu')
            ->cookie($this->makeSessionCookie($result->rawToken));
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
