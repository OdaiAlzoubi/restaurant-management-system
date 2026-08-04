@extends('layouts.app')

@section('title', 'Waiter Dashboard')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">
            <i class="bi bi-person-workspace me-2"></i>Tables
        </h1>
        <span class="text-muted small" id="last-refresh">—</span>
    </div>

    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>
        Tap a table to place a customer order. Serve a ready order when the food is brought out.
    </div>

    <div id="tables-grid" class="row g-4">
        <div class="col-12 text-center text-muted py-5">Loading tables…</div>
    </div>

    <form id="new-order-form" method="POST" action="{{ route('waiter.tables.orders.store', ['table' => '__TABLE__']) }}" class="d-none">
        @csrf
        <input type="hidden" name="table" value="">
        <input type="hidden" name="items" id="new-items-payload">
        <input type="hidden" name="notes" id="new-notes-payload">
    </form>

    <div class="modal fade" id="newOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="new-order-title">New order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        @foreach ($menuItems as $item)
                            <div class="col-md-6 menu-pick" data-item="{{ $item->id }}" data-price="{{ (float) $item->price }}">
                                <div class="border rounded p-2 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold small">{{ $item->getTranslation('name', app()->getLocale(), false) }}</div>
                                        <div class="text-muted small">${{ number_format((float) $item->price, 2) }}</div>
                                    </div>
                                    <div class="input-group input-group-sm" style="width: 110px">
                                        <button class="btn btn-outline-secondary pick-minus" type="button">-</button>
                                        <input type="number" class="form-control text-center pick-qty" value="0" min="0" max="50">
                                        <button class="btn btn-outline-secondary pick-plus" type="button">+</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Selected: <strong id="pick-count">0</strong></span>
                    <button type="button" class="btn btn-success" id="submit-new-order">Place order</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .table-card { cursor: pointer; }
        .table-card.occupied { border-color: #fd7e14; }
        .table-card.occupied.table-ready { border-color: #198754; }
        .table-card.occupied.table-served { border-color: #6c757d; }
    </style>
@endpush

@push('scripts')
    <script nonce="{{ $cspNonce }}">
        (function () {
            const grid = document.getElementById('tables-grid');
            const refreshEl = document.getElementById('last-refresh');
            const url = @json(route('waiter.tables.data'));
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const form = document.getElementById('new-order-form');
            const modalEl = document.getElementById('newOrderModal');
            const orderUrlBase = @json(route('waiter.tables.orders.store', ['table' => '__TABLE__']));
            let selectedTableId = null;

            const statusBadge = {
                available: ['bg-success', 'Available'],
                occupied: ['bg-warning text-dark', 'Occupied'],
                inactive: ['bg-secondary', 'Inactive'],
            };

            const orderLabels = {
                pending: ['bg-warning text-dark', 'Pending'],
                accepted: ['bg-info text-dark', 'Accepted'],
                preparing: ['bg-primary text-white', 'Preparing'],
                ready: ['bg-success text-white', 'Ready'],
                served: ['bg-secondary text-white', 'Served'],
            };

            function selectedCount() {
                return [...document.querySelectorAll('.pick-qty')].reduce((n, el) => n + parseInt(el.value, 10), 0);
            }

            document.querySelectorAll('.pick-plus').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = btn.closest('.input-group').querySelector('.pick-qty');
                    input.value = Math.min(50, parseInt(input.value, 10) + 1);
                    document.getElementById('pick-count').textContent = selectedCount();
                });
            });

            document.querySelectorAll('.pick-minus').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = btn.closest('.input-group').querySelector('.pick-qty');
                    input.value = Math.max(0, parseInt(input.value, 10) - 1);
                    document.getElementById('pick-count').textContent = selectedCount();
                });
            });

            document.getElementById('submit-new-order').addEventListener('click', () => {
                const items = [];
                document.querySelectorAll('.menu-pick').forEach((card) => {
                    const qty = parseInt(card.querySelector('.pick-qty').value, 10) || 0;
                    if (qty > 0) items.push({ menu_item_id: parseInt(card.dataset.item, 10), quantity: qty });
                });
                if (items.length === 0) return;
                document.getElementById('new-items-payload').value = JSON.stringify(items);
                document.getElementById('new-notes-payload').value = '';
                form.action = orderUrlBase.replaceAll('__TABLE__', selectedTableId);
                form.submit();
            });

            function render(payload) {
                const tables = payload.tables || [];
                refreshEl.textContent = 'Updated ' + new Date().toLocaleTimeString();

                if (tables.length === 0) {
                    grid.innerHTML = '<div class="col-12 text-center text-muted py-5">No tables for this branch.</div>';
                    return;
                }

                grid.innerHTML = tables.map((table) => {
                    const [oc, ol] = statusBadge[table.status] ?? ['bg-light text-dark', table.status];
                    const order = table.active_order;
                    let body = '';

                    if (order) {
                        const [oc2, ol2] = orderLabels[order.status] ?? ['bg-light text-dark', order.status];
                        const serveUrl = @json(route('waiter.orders.serve', '__ORDER__')).replaceAll('__ORDER__', order.id);
                        body = `
                            <ul class="list-group list-group-flush mb-3">
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span>${order.order_number}</span>
                                    <span class="badge rounded-pill ${oc2}">${ol2}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0 small">
                                    <span>Items</span><span>${order.items_count}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="fw-semibold">Total</span>
                                    <span class="fw-semibold">$${parseFloat(order.total_amount).toFixed(2)}</span>
                                </li>
                            </ul>
                            ${order.status === 'ready'
                                ? `<form method="POST" action="${serveUrl}">
                                        <input type="hidden" name="_token" value="${csrf}">
                                        <button class="btn btn-success w-100">Serve order</button>
                                   </form>`
                                : ''}`;
                    } else {
                        body = '<div class="text-muted small py-2">No active order</div>';
                    }

                    return `
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <div class="card table-card shadow-sm ${table.status === 'available' ? '' : (order ? 'occupied table-' + order.status : 'occupied')}" data-table-id="${table.id}">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h5 class="mb-0">${table.label}</h5>
                                        <span class="badge rounded-pill ${oc}">${ol}</span>
                                    </div>
                                    <div class="text-muted small mb-2">${table.seats_count} seats</div>
                                    ${body}
                                </div>
                            </div>
                        </div>`;
                }).join('');
            }

            grid.addEventListener('click', (e) => {
                if (e.target.closest('form')) return;
                const card = e.target.closest('.table-card');
                if (!card) return;
                selectedTableId = card.dataset.tableId;
                document.getElementById('new-order-title').textContent = 'New order — ' + card.querySelector('h5').textContent;
                document.querySelectorAll('.pick-qty').forEach((el) => { el.value = 0; });
                document.getElementById('pick-count').textContent = '0';
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });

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