<?php

namespace App\Domains\QrSession\Http\Controllers;

use App\Domains\QrSession\Actions\CloseQrSessionAction;
use App\Domains\QrSession\Repositories\QrSessionRepositoryInterface;
use App\Domains\Restaurant\Models\DiningTable;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffQrSessionController extends Controller
{
    public function __construct(
        private QrSessionRepositoryInterface $sessions,
        private CloseQrSessionAction $closeSessions,
    ) {}

    public function show(DiningTable $table): View
    {
        $latest = $this->sessions->latestSessionForTable($table->id);

        $session = $latest?->isActive() ? $latest : null;

        if ($session !== null) {
            $this->authorize('view', $session);

            $session->loadCount('tokens')->load('closedBy');
        }

        return view('admin.tables.session', [
            'table' => $table,
            'session' => $session,
        ]);
    }

    public function close(DiningTable $table): RedirectResponse
    {
        $session = $table->activeSession()->first();

        if ($session === null) {
            return back()->with(
                'status',
                __('tables.session_close_none', ['number' => $table->table_number]),
            );
        }

        $this->authorize('close', $session);

        $this->closeSessions->close($session, auth()->user());

        return back()->with(
            'status',
            __('tables.session_closed', ['number' => $table->table_number]),
        );
    }
}
