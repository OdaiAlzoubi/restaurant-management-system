@extends('layouts.app')

@section('title', __('reports.sales_title'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">
            <i class="bi bi-graph-up me-2"></i>{{ __('reports.sales_heading') }}
        </h1>
        <form method="GET" action="{{ route('reports.sales.export') }}" class="d-flex gap-2 align-items-end justify-content-end flex-wrap">
            <input type="hidden" name="from" value="{{ $from->toDateString() }}">
            <input type="hidden" name="to" value="{{ $to->toDateString() }}">
            <input type="hidden" name="branch" value="{{ $branchId }}">
            <button class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-download me-1"></i>{{ __('reports.export_csv') }}
            </button>
        </form>
    </div>

    <form method="GET" action="{{ route('reports.sales') }}" class="row g-3 align-items-end bg-white p-3 rounded border mb-4">
        <div class="col-md-3">
            <label class="form-label small mb-1">{{ __('reports.from') }}</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">{{ __('reports.to') }}</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm" required>
        </div>
        @if ($branches->isNotEmpty())
            <div class="col-md-3">
                <label class="form-label small mb-1">{{ __('reports.branch') }}</label>
                <select name="branch" class="form-select form-select-sm">
                    <option value="">{{ __('reports.all_branches') }}</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>
                            {{ $branch->getTranslation('name', app()->getLocale(), false) }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-auto">
            <button class="btn btn-primary btn-sm">{{ __('reports.apply') }}</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('reports.date') }}</th>
                        <th class="text-center">{{ __('reports.orders') }}</th>
                        <th class="text-end">{{ __('reports.gross') }}</th>
                        <th class="text-end">{{ __('common.tax') }}</th>
                        <th class="text-end">{{ __('common.service_charge') }}</th>
                        <th class="text-end">{{ __('reports.discount') }}</th>
                        <th class="text-end">{{ __('reports.net') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td class="text-center">{{ $row['order_count'] }}</td>
                            <td class="text-end">${{ number_format($row['gross_revenue'], 2) }}</td>
                            <td class="text-end">${{ number_format($row['tax'], 2) }}</td>
                            <td class="text-end">${{ number_format($row['service'], 2) }}</td>
                            <td class="text-end">${{ number_format($row['discount'], 2) }}</td>
                            <td class="text-end">${{ number_format($row['net_revenue'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('reports.empty') }}</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>{{ __('common.total') }}</td>
                            <td class="text-center">{{ $totals['orders'] }}</td>
                            <td class="text-end">${{ number_format($totals['gross'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['tax'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['service'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['discount'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['gross'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection