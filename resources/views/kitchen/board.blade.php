@extends('layouts.app')

@section('title', 'Kitchen Board')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">
            <i class="bi bi-fire me-2"></i>Kitchen Board
        </h1>
        <span class="text-muted small" id="last-refresh">—</span>
    </div>

    <div id="kitchen-queue" class="row g-4">
        <div class="col-12 text-center text-muted py-5">Loading orders…</div>
    </div>
@endsection

@push('styles')
    <style>
        .order-card.urgency-critical { border-color: #dc3545; box-shadow: 0 0 0 4px rgba(220, 53, 69, .12); }
        .order-card.urgency-high { border-color: #fd7e14; }
        .order-card.urgency-medium { border-color: #ffc107; }
        .item-ready { opacity: .55; text-decoration: line-through; }
        .btn-transition:disabled { opacity: .35; }
    </style>
@endpush

@push('scripts')
    <script nonce="{{ $cspNonce }}">
        (function () {
            const container = document.getElementById('kitchen-queue');
            const refreshEl = document.getElementById('last-refresh');
            const url = @json(route('kitchen.board.data'));
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const itemReadyUrl = @json(route('kitchen.items.ready', ['order' => '__ORDER__', 'item' => '__ITEM__']));
            const acceptUrl = @json(route('kitchen.orders.accept', '__ORDER__'));
            const prepareUrl = @json(route('kitchen.orders.prepare', '__ORDER__'));

            const statusLabels = {
                pending: 'Pending',
                accepted: 'Accepted',
                preparing: 'Preparing',
                ready: 'Ready',
            };

            function form(url, label, cls, disabled) {
                return `
                    <form method="POST" action="${url}" class="d-inline">
                        <input type="hidden" name="_token" value="${csrf}">
                        <button class="btn btn-sm ${cls}" ${disabled ? 'disabled' : ''}>${label}</button>
                    </form>`;
            }

            function itemRow(orderId) {
                return (item) => `
                    <li class="list-group-item d-flex justify-content-between align-items-center px-2 ${item.status === 'ready' ? 'item-ready' : ''}">
                        <div>
                            <span class="fw-semibold">${item.name}</span>
                            <span class="text-muted small"> × ${item.quantity}</span>
                            ${item.notes ? `<div class="small text-warning">${item.notes}</div>` : ''}
                        </div>
                        <div>
                            <span class="badge bg-light text-dark border me-2">${statusLabels[item.status] ?? item.status}</span>
                            ${form(itemReadyUrl.replaceAll('__ORDER__', orderId).replaceAll('__ITEM__', item.id), '✓', 'btn-outline-success', item.status === 'ready')}
                        </div>
                    </li>`;
            }

            function actionButtons(order) {
                let out = '';
                if (order.status === 'pending') {
                    out += form(acceptUrl.replaceAll('__ORDER__', order.id), 'Accept', 'btn-success');
                }
                if (order.status === 'accepted') {
                    out += form(prepareUrl.replaceAll('__ORDER__', order.id), 'Start preparing', 'btn-warning');
                }
                return out;
            }

            function render(payload) {
                const rows = payload.queue || [];
                refreshEl.textContent = 'Updated ' + new Date().toLocaleTimeString();

                if (rows.length === 0) {
                    container.innerHTML = '<div class="col-12 text-center text-muted py-5">No active orders.</div>';
                    return;
                }

                container.innerHTML = rows.map((order) => `
                    <div class="col-lg-6 col-xl-4">
                        <div class="card order-card h-100 ${order.urgency === 'normal' ? '' : 'urgency-' + order.urgency}">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span class="fw-bold">${order.order_number}</span>
                                <span class="text-muted small">Table ${order.table_label} · ${order.waiting_minutes}m</span>
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">${order.items.map(itemRow(order.id)).join('')}</ul>
                                ${order.all_items_ready && order.status === 'preparing'
                                    ? '<div class="alert alert-success mt-3 mb-0 py-2">All items ready</div>'
                                    : ''}
                            </div>
                            ${actionButtons(order) ? `<div class="card-footer bg-white text-end">${actionButtons(order)}</div>` : ''}
                        </div>
                    </div>
                `).join('');
            }

            async function poll() {
                try {
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (res.ok) render(await res.json());
                } catch (e) {
                    // ignore transient errors
                }
            }

            poll();
            setInterval(poll, 8000);
        })();
    </script>
@endpush