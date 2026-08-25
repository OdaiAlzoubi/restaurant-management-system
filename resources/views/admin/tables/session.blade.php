@extends('layouts.app')

@section('title', __('tables.session_title', ['table' => $table->table_number]))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ __('tables.session_heading', ['table' => $table->table_number]) }}</h1>
            <p class="text-muted mb-0">{{ $table->branch?->getTranslation('name', app()->getLocale()) ?? '' }}</p>
        </div>
        <a href="{{ route('admin.tables.index', $table->branch_id) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>{{ __('tables.back_to_branches') }}
        </a>
    </div>

    @if (! $session)
        <div class="card shadow-sm">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-hourglass-split display-3"></i>
                <p class="mt-3 mb-0">{{ __('tables.session_none') }}</p>
            </div>
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-header">
                <i class="bi bi-qr-code me-1"></i>{{ __('tables.session_title', ['table' => $table->table_number]) }}
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <x-status-badge :status="$session->status->value" />
                </div>

                <div class="row g-3 small">
                    <div class="col-md-6 col-lg-3">
                        <div class="fw-semibold text-dark">{{ __('tables.session_started') }}</div>
                        <div>{{ $session->created_at?->format('Y-m-d H:i') }}</div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="fw-semibold text-dark">{{ __('tables.session_expires') }}</div>
                        <div>{{ $session->expires_at?->format('Y-m-d H:i') }}</div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="fw-semibold text-dark">{{ __('tables.session_last_activity') }}</div>
                        <div>{{ $session->last_activity_at?->format('Y-m-d H:i') ?? '—' }}</div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="fw-semibold text-dark">{{ __('tables.session_devices') }}</div>
                        <div>{{ $session->tokens_count ?? $session->tokens()->count() }}</div>
                    </div>
                    @if ($session->closedBy)
                        <div class="col-md-6">
                            <div class="fw-semibold text-dark">{{ __('tables.session_closed_by') }}</div>
                            <div>{{ $session->closedBy->name }}</div>
                        </div>
                    @endif
                </div>

                @can('close', $session)
                    <div class="mt-4 d-flex justify-content-end">
                        <form method="POST" action="{{ route('admin.tables.session.close', $table) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger"
                                    onclick="return confirm(@js(__('tables.session_close_confirm')));">
                                <i class="bi bi-x-circle me-1"></i>{{ __('tables.session_close') }}
                            </button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    @endif
@endsection
