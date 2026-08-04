@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="bi bi-journal-text me-2"></i>Audit Logs</h1>
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="d-flex gap-2">
            <select name="action" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Resource</th>
                        <th>IP / Agent</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>
                                @if ($log->user)
                                    {{ $log->user->name }} <span class="text-muted">({{ $log->user->email }})</span>
                                @else
                                    <span class="text-muted">system</span>
                                @endif
                            </td>
                            <td><span class="badge bg-info text-dark">{{ $log->action }}</span></td>
                            <td class="small">
                                {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                                @if ($log->new_values)
                                    <pre class="text-muted mt-1 mb-0 small" style="white-space: pre-wrap;">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @endif
                            </td>
                            <td class="small text-muted">
                                {{ $log->ip_address ?? '—' }}
                                @if ($log->user_agent)
                                    <br>{{ $log->user_agent }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No audit entries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $logs->links() }}
    </div>
@endsection