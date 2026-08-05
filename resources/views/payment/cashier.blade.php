@extends('layouts.app')

@section('title', __('payment.cashier_title'))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">
            <i class="bi bi-cash-coin me-2"></i>{{ __('payment.ready_to_pay') }}
        </h1>
        <span class="text-muted small">{{ __('payment.served_count', ['count' => $orders->count()]) }}</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        @forelse ($orders as $order)
            <div class="col-lg-4 col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold">{{ $order->order_number }}</span>
                        <span class="text-muted small">{{ $order->table?->label }}</span>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush mb-3">
                            @foreach ($order->items as $item)
                                <li class="list-group-item d-flex justify-content-between px-0 small">
                                    <span>{{ $item->nameIn(app()->getLocale()) ?: $item->nameIn('en') }} &times; {{ $item->quantity }}</span>
                                    <span>${{ number_format((float) $item->line_subtotal, 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="d-flex justify-content-between small text-muted">
                            <span>{{ __('common.subtotal') }}</span><span>${{ number_format((float) $order->subtotal, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted">
                            <span>{{ __('payment.tax_rate', ['rate' => $order->restaurant?->tax_rate ?? 0]) }}</span><span>${{ number_format((float) $order->tax_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted">
                            <span>{{ __('common.service_charge') }}</span><span>${{ number_format((float) $order->service_charge_amount, 2) }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>{{ __('common.total') }}</span>
                            <span>${{ number_format((float) $order->total_amount, 2) }}</span>
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <form method="POST" action="{{ route('cashier.orders.pay', $order) }}">
                            @csrf
                            <div class="d-flex gap-2">
                                <select name="method" class="form-select form-select-sm" required>
                                    <option value="cash">{{ __('payment.cash') }}</option>
                                    <option value="card">{{ __('payment.card_manual') }}</option>
                                </select>
                                <button class="btn btn-success btn-sm flex-grow-1">{{ __('payment.record_payment') }}</button>
                            </div>
                            <input type="text" name="note" class="form-control form-control-sm mt-2" placeholder="{{ __('payment.reference_note') }}" maxlength="255">
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center text-muted py-5">
                {{ __('payment.empty') }}
            </div>
        @endforelse
    </div>
@endsection