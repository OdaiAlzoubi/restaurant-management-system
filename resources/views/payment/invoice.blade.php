@extends('layouts.app')

@section('title', __('payment.title', ['number' => $order->order_number]))

@section('content')
    <div class="container py-4" style="max-width: 720px">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0">
                <i class="bi bi-receipt me-2"></i>{{ __('payment.heading') }}
            </h1>
            <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>{{ __('common.print') }}
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-center border-bottom pb-3 mb-3">
                    <h2 class="h5 mb-1">{{ $order->restaurant?->getTranslation('name', app()->getLocale(), false) ?? config('app.name') }}</h2>
                    <div class="text-muted small">{{ __('payment.order', ['number' => $order->order_number]) }} · {{ $order->created_at?->format('Y-m-d H:i') }}</div>
                    <div class="text-muted small">{{ $order->table?->label }} · {{ $order->branch?->getTranslation('name', app()->getLocale(), false) ?? '' }}</div>
                </div>

                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>{{ __('common.item') }}</th>
                            <th class="text-center">{{ __('common.qty') }}</th>
                            <th class="text-end">{{ __('common.line_total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->nameIn(app()->getLocale()) ?: $item->nameIn('en') }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">${{ number_format((float) $item->line_subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="d-flex flex-column align-items-end">
                    <div class="d-flex justify-content-between small" style="width: 220px">
                        <span>{{ __('common.subtotal') }}</span><span>${{ number_format((float) $order->subtotal, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small" style="width: 220px">
                        <span>{{ __('common.tax') }}</span><span>${{ number_format((float) $order->tax_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small" style="width: 220px">
                        <span>{{ __('common.service_charge') }}</span><span>${{ number_format((float) $order->service_charge_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold mt-1 border-top pt-2" style="width: 220px">
                        <span>{{ __('common.total') }}</span><span>${{ number_format((float) $order->total_amount, 2) }}</span>
                    </div>
                </div>

                <hr>

                <div class="row text-center small text-muted">
                    <div class="col">
                        <div class="fw-semibold text-dark">{{ __('common.payment_method') }}</div>
                        <div>{{ $payment->method->label() }}</div>
                    </div>
                    <div class="col">
                        <div class="fw-semibold text-dark">{{ __('common.reference') }}</div>
                        <div>{{ $payment->reference }}</div>
                    </div>
                    <div class="col">
                        <div class="fw-semibold text-dark">{{ __('common.paid_at') }}</div>
                        <div>{{ $payment->paid_at?->format('Y-m-d H:i') }}</div>
                    </div>
                </div>

                @if ($payment->note)
                    <div class="text-muted small mt-3">{{ __('payment.note', ['note' => $payment->note]) }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        @media print {
            nav, footer, .btn { display: none !important; }
        }
    </style>
@endpush