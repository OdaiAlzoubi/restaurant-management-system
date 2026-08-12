@extends('layouts.app')

@section('title', $restaurant->getTranslation('name', app()->getLocale()))

@section('content')
    <div class="text-center py-5">
        <h1 class="display-5 fw-bold">{{ $restaurant->getTranslation('name', app()->getLocale(), false) }}</h1>
        @if ($restaurant->logo_path)
            <img src="{{ Storage::url($restaurant->logo_path) }}" class="mt-2" style="max-height: 90px" alt="{{ __('public-menu.logo_alt') }}">
        @endif
    </div>

    <div class="container pb-5" id="menu-app">
        @forelse ($categories as $categoryId => $categoryItems)
            @php
                $category = $categoryItems->first()->category;
            @endphp
            <section class="mb-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <h2 class="h4 mb-0">{{ $category->getTranslation('name', app()->getLocale(), false) }}</h2>
                    <div class="flex-grow-1" style="border-bottom: 1px dashed #dee2e6"></div>
                </div>

                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                    @foreach ($categoryItems as $item)
                        <div class="col">
                            <div class="card h-100 shadow-sm menu-card"
                                data-item="{{ $item->id }}"
                                data-price="{{ (float) $item->price }}"
                                data-name="{{ $item->getTranslation('name', app()->getLocale(), false) }}">
                                @if ($item->image_path)
                                    <img src="{{ Storage::url($item->image_path) }}" class="card-img-top" style="height: 180px; object-fit: cover"
                                        alt="{{ $item->name }}">
                                @else
                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center text-muted" style="height: 180px">
                                        <i class="bi bi-egg-fried fs-1"></i>
                                    </div>
                                @endif
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h5 class="card-title mb-0">{{ $item->getTranslation('name', app()->getLocale(), false) }}</h5>
                                        <span class="badge bg-success fs-6">
                                            ${{ number_format((float) $item->price, 2) }}
                                        </span>
                                    </div>
                                    @if ($item->getTranslation('description', app()->getLocale(), false))
                                        <p class="card-text text-muted small mt-2">
                                            {{ $item->getTranslation('description', app()->getLocale(), false) }}
                                        </p>
                                    @endif

                                    @if ($item->addons->isNotEmpty())
                                        <div class="mt-2">
                                            <span class="text-muted small">{{ __('public-menu.addons') }}</span>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($item->addons as $addon)
                                                    <label class="badge bg-light text-dark border addon-label" style="cursor: pointer" data-price="{{ (float) $addon->price }}">
                                                        <input type="checkbox" class="form-check-input addon-check" value="{{ $addon->id }}">
                                                        {{ $addon->getTranslation('name', app()->getLocale(), false) }}
                                                        (+${{ number_format((float) $addon->price, 2) }})
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <div class="mt-auto d-flex align-items-center gap-2 pt-3">
                                        <div class="input-group input-group-sm quantity-control" style="width: 130px">
                                            <button class="btn btn-outline-secondary qty-minus" type="button">-</button>
                                            <input type="number" class="form-control text-center qty-input" value="1" min="1" max="50" readonly>
                                            <button class="btn btn-outline-secondary qty-plus" type="button">+</button>
                                        </div>
                                        <button class="btn btn-primary btn-sm flex-grow-1 add-to-cart" type="button">
                                            <i class="bi bi-cart-plus me-1"></i>{{ __('public-menu.add') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="text-center text-muted py-5">{{ __('public-menu.empty') }}</div>
        @endforelse
    </div>

    <form id="place-order-form" method="POST" action="{{ route('orders.store') }}" class="d-none">
        @csrf
        <input type="hidden" name="items" id="items-payload">
        <input type="hidden" name="notes" id="notes-payload">
    </form>

    <div class="cart-bar d-none" id="cart-bar">
        <div class="container d-flex align-items-center justify-content-between py-2">
            <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas">
                <i class="bi bi-cart3 me-1"></i>{{ __('public-menu.cart') }}<span id="cart-count">0</span>)
            </button>
            <span class="text-white fw-bold" id="cart-total">$0.00</span>
        </div>
    </div>

    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="cartOffcanvas" style="height: 70vh">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">{{ __('public-menu.your_order') }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div class="cart-items"></div>
            <div class="form-group my-3">
                <label for="order-notes" class="form-label">{{ __('public-menu.notes') }}</label>
                <textarea id="order-notes" class="form-control" rows="2" maxlength="500"></textarea>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted">{{ __('common.total') }}</span>
                    <div class="fs-4 fw-bold" id="cart-total-big">$0.00</div>
                </div>
                <button class="btn btn-success btn-lg" id="place-order-btn" type="button">
                    <i class="bi bi-check2-circle me-1"></i>{{ __('public-menu.place_order') }}
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const cart = new Map();

            const fmt = (n) => '$' + n.toFixed(2);

            function cardOf(el) {
                return el.closest('.menu-card');
            }

            function entryOf(itemId) {
                if (!cart.has(itemId)) {
                    cart.set(itemId, { qty: 0, addons: [] });
                }
                return cart.get(itemId);
            }

            function lineTotal(itemId) {
                const card = document.querySelector(`.menu-card[data-item="${itemId}"]`);
                const entry = cart.get(itemId);
                let total = parseFloat(card.dataset.price) * entry.qty;
                card.querySelectorAll('.addon-check:checked').forEach((box) => {
                    total += parseFloat(box.closest('.addon-label').dataset.price);
                });
                return total;
            }

            function render() {
                let count = 0;
                let total = 0;
                const container = document.querySelector('.cart-items');
                container.innerHTML = '';

                cart.forEach((entry, itemId) => {
                    count += entry.qty;
                    total += lineTotal(itemId);
                    const card = document.querySelector(`.menu-card[data-item="${itemId}"]`);
                    const row = document.createElement('div');
                    row.className = 'd-flex justify-content-between align-items-center border-bottom py-2';
                    row.innerHTML = `
                        <div>
                            <div class="fw-semibold">${card.dataset.name} &times; ${entry.qty}</div>
                            <div class="small text-muted">${fmt(lineTotal(itemId))}</div>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-secondary row-minus" type="button" data-item="${itemId}">-</button>
                            <button class="btn btn-outline-danger row-remove" type="button" data-item="${itemId}">&times;</button>
                        </div>`;
                    container.appendChild(row);
                });

                document.getElementById('cart-count').textContent = count;
                document.getElementById('cart-total').textContent = fmt(total);
                document.getElementById('cart-total-big').textContent = fmt(total);
                document.getElementById('cart-bar').classList.toggle('d-none', count === 0);
            }

            document.querySelectorAll('.qty-plus').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = btn.closest('.quantity-control').querySelector('.qty-input');
                    input.value = Math.min(50, parseInt(input.value, 10) + 1);
                });
            });

            document.querySelectorAll('.qty-minus').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = btn.closest('.quantity-control').querySelector('.qty-input');
                    input.value = Math.max(1, parseInt(input.value, 10) - 1);
                });
            });

            document.querySelectorAll('.add-to-cart').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const card = cardOf(btn);
                    const entry = entryOf(card.dataset.item);
                    const addons = [];
                    card.querySelectorAll('.addon-check:checked').forEach((box) => {
                        addons.push(parseInt(box.value, 10));
                    });
                    const qty = parseInt(card.querySelector('.qty-input').value, 10) || 1;
                    const addonSet = new Set([...entry.addons, ...addons]);
                    cart.set(card.dataset.item, { qty: entry.qty + qty, addons: [...addonSet] });
                    render();
                });
            });

            document.querySelector('.cart-items').addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-item]');
                if (!btn) return;
                const entry = cart.get(btn.dataset.item);
                if (btn.classList.contains('row-minus')) {
                    entry.qty -= 1;
                    if (entry.qty <= 0) cart.delete(btn.dataset.item);
                } else if (btn.classList.contains('row-remove')) {
                    cart.delete(btn.dataset.item);
                }
                render();
            });

            document.getElementById('place-order-btn').addEventListener('click', () => {
                const payload = [];
                cart.forEach((entry, itemId) => {
                    payload.push({
                        menu_item_id: parseInt(itemId, 10),
                        quantity: entry.qty,
                        addons: entry.addons.length
                            ? entry.addons.map((id) => ({ id, quantity: 1 }))
                            : null,
                    });
                });
                document.getElementById('items-payload').value = JSON.stringify(payload);
                document.getElementById('notes-payload').value = document.getElementById('order-notes').value;
                document.getElementById('place-order-form').submit();
            });
        })();
    </script>
@endpush

@push('styles')
    <style>
        .cart-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            background: #212529;
            z-index: 1030;
        }
        .addon-check {
            margin-top: 0;
        }
    </style>
@endpush
