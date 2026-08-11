<?php

namespace App\Domains\Reporting\Http\Controllers;

use App\Domains\Reporting\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view-audit-logs');

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->latest()
            ->when($request->input('action'), fn ($q, string $action) => $q->where('action', $action))
            ->paginate(50)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
