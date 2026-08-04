@props([
    'amount' => 0.0,
    'currency' => 'USD',
    'cents' => false,
])

@php
    $formatted = $cents ? \App\Shared\Helpers\MoneyHelper::formatMoney((float) $amount / 100, $currency)
        : \App\Shared\Helpers\MoneyHelper::formatMoney((float) $amount, $currency);
@endphp

<span class="fw-semibold">{{ $formatted }}</span>
