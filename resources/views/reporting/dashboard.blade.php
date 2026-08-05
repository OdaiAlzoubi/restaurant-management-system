@extends('layouts.app')

@section('title', __('reports.dashboard_title'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">
            <i class="bi bi-speedometer2 me-2"></i>{{ __('reports.dashboard_title') }}
        </h1>
        <span class="text-muted small">{{ $metrics['date'] }}</span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <div class="display-6 fw-bold">{{ $metrics['order_count'] }}</div>
                    <div class="text-muted small">{{ __('reports.orders_today') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <div class="display-6 fw-bold text-success">${{ number_format($metrics['revenue'], 2) }}</div>
                    <div class="text-muted small">{{ __('reports.revenue', ['completed' => $metrics['completed_order_count']]) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <div class="display-6 fw-bold text-warning">{{ $metrics['active_orders'] }}</div>
                    <div class="text-muted small">{{ __('reports.active_orders') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <div class="display-6 fw-bold">{{ $metrics['occupancy_rate'] }}%</div>
                    <div class="text-muted small">{{ __('reports.tables_occupied', ['occupied' => $metrics['occupied_tables'], 'total' => $metrics['table_count']]) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">{{ __('reports.popular_items') }}</div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('common.item') }}</th>
                                <th class="text-center">{{ __('common.qty') }}</th>
                                <th class="text-end">{{ __('reports.revenue_col') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($popular as $item)
                                <tr>
                                    <td>{{ $item['name'] }}</td>
                                    <td class="text-center">{{ $item['quantity'] }}</td>
                                    <td class="text-end">${{ number_format($item['revenue'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">{{ __('reports.no_completed') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header">{{ __('reports.avg_order_total') }}</div>
                <div class="card-body text-center py-5">
                    <div class="display-5 fw-bold">${{ number_format($metrics['average_order_total'], 2) }}</div>
                    <div class="text-muted small mt-2">{{ __('reports.avg_caption') }}</div>
                    <a href="{{ route('reports.dashboard') }}" class="btn btn-outline-primary btn-sm mt-4">
                        <i class="bi bi-graph-up me-1"></i>{{ __('reports.open_sales') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection