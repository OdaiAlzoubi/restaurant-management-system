@props([
    'status' => 'unknown',
    'label' => null,
])

@php
    $classes = match ((string) $status) {
        'active', 'available', 'completed', 'paid', 'success', 'served' => 'text-bg-success',
        'pending', 'reserved', 'accepted' => 'text-bg-info',
        'preparing', 'ready', 'in_progress' => 'text-bg-primary',
        'expired', 'cancelled', 'failed', 'refunded', 'inactive', 'closed' => 'text-bg-secondary',
        'occupied' => 'text-bg-warning',
        default => 'text-bg-light',
    };
    $label ??= \Illuminate\Support\Facades\Lang::has('status.'.$status)
        ? __('status.'.$status)
        : ucfirst(str_replace('_', ' ', (string) $status));
@endphp

<span class="badge {{ $classes }}">{{ $label }}</span>
