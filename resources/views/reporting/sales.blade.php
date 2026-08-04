@extends('layouts.app')

@section('title', 'Sales Report')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">
            <i class="bi bi-graph-up me-2"></i>Sales report
        </h1>
        <form method="GET" action="{{ route('reports.sales.export') }}" class="d-flex gap-2 align-items-end justify-content-end flex-wrap">
            <input type="hidden" name="from" value="{{ $from->toDateString() }}">
            <input type="hidden" name="to" value="{{ $to->toDateString() }}">
            <input type="hidden" name="branch" value="{{ $branchId }}">
            <button class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-download me-1"></i>Export CSV
            </button>
        </form>
    </div>

    <form method="GET" action="{{ route('reports.sales') }}" class="row g-3 align-items-end bg-white p-3 rounded border mb-4">
        <div class="col-md-3">
            <label class="form-label small mb-1">From</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">To</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm" required>
        </div>
        @if ($branches->isNotEmpty())
            <div class="col-md-3">
                <label class="form-label small mb-1">Branch</label>
                <select name="branch" class="form-select form-select-sm">
                    <option value="">All branches</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>
                            {{ $branch->getTranslation('name', app()->getLocale(), false) }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-auto">
            <button class="btn btn-primary btn-sm">Apply</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="text-center">Orders</th>
                        <th class="text-end">Gross</th>
                        <th class="text-end">Tax</th>
                        <th class="text-end">Service</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net</th>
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
                        <tr><td colspan="7" class="text-center text-muted py-4">No completed orders in this range.</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>Total</td>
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