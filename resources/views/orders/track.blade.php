@extends('layouts.app')

@section('title', __('orders.title', ['number' => $order->order_number]))

@section('content')
    <div class="container py-5" style="max-width: 640px">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h1 class="display-6 fw-bold mb-1" id="order-number">{{ $order->order_number }}</h1>
                <p class="text-muted mb-3">
                    <i class="bi bi-clock me-1"></i>{{ $order->created_at?->format('H:i') }}
                </p>

                <div class="status-pill status-{{ $order->status->value }}" id="status-pill">
                    <span class="spinner-border spinner-border-sm me-2 d-none" id="status-spinner"></span>
                    <span id="status-label">{{ $order->status->label() }}</span>
                </div>

                <hr>

                <div class="text-start">
                    <ul class="list-group list-group-flush" id="items-list">
                        @foreach ($order->items as $item)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <div class="fw-semibold">{{ $item->nameIn(app()->getLocale()) ?: $item->nameIn('en') }}</div>
                                    <div class="text-muted small">&times; {{ $item->quantity }}</div>
                                </div>
                                <span class="badge rounded-pill bg-light text-dark border item-status" data-name="{{ $item->nameIn('en') }}">
                                    {{ $item->item_status->label() }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="d-flex justify-content-between fw-bold mt-3">
                    <span>{{ __('common.total') }}</span>
                    <span id="order-total">${{ number_format((float) $order->total_amount, 2) }}</span>
                </div>

                <a href="{{ route('menu.public', ['branch' => $order->branch_id]) }}" class="btn btn-outline-primary mt-4 w-100">
                    <i class="bi bi-plus-circle me-1"></i>{{ __('orders.order_more') }}
                </a>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .status-pill {
            display: inline-block;
            padding: 0.5rem 1.25rem;
            border-radius: 50rem;
            font-weight: 600;
            background: #e9ecef;
            color: #212529;
        }
        .status-pending, .status-accepted { background: #fff3cd; color: #664d03; }
        .status-preparing { background: #cfe2ff; color: #084298; }
        .status-ready { background: #d1e7dd; color: #0f5132; }
        .status-served, .status-completed { background: #e9ecef; color: #212529; }
        .status-cancelled { background: #f8d7da; color: #842029; }
    </style>
@endpush

@push('scripts')
    <script nonce="{{ $cspNonce }}">
        (function () {
            const url = @json(route('orders.status', $order));
            const orderNumber = @json($order->order_number);

            function setStatus(status) {
                const pill = document.getElementById('status-pill');
                pill.classList.remove(
                    'status-pending', 'status-accepted', 'status-preparing',
                    'status-ready', 'status-served', 'status-completed', 'status-cancelled'
                );
                pill.classList.add('status-' + status);
            }

            async function poll() {
                try {
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (!res.ok) return;
                    const data = await res.json();

                    document.getElementById('status-label').textContent = data.status_label;
                    setStatus(data.status);

                    const statuses = data.items || [];
                    document.querySelectorAll('.item-status').forEach((el) => {
                        const match = statuses.find((s) => s.name === el.dataset.name);
                        if (match) el.textContent = match.status;
                    });
                } catch (e) {
                    // ignore transient errors
                }
            }

            setInterval(poll, 5000);
        })();
    </script>
@endpush
