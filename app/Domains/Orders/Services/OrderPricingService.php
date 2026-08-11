<?php

namespace App\Domains\Orders\Services;

class OrderPricingService
{
    /**
     * Compute totals for a set of items (each with unit_price, quantity,
     * and optional addons with a computed subtotal contribution).
     *
     * @param  array<int, array{
     *     unit_price: float,
     *     quantity: int,
     *     addons_total?: float,
     * }>  $lines
     * @return array{subtotal: float, tax_amount: float, service_charge_amount: float, discount_amount: float, total_amount: float}
     */
    public function calculate(
        array $lines,
        float $taxRatePercent = 0.0,
        float $serviceChargeRatePercent = 0.0,
        float $discountAmount = 0.0,
    ): array {
        $subtotal = 0.0;

        foreach ($lines as $line) {
            $lineTotal = (float) $line['unit_price'] * (int) $line['quantity'];
            $lineTotal += (float) ($line['addons_total'] ?? 0.0);
            $subtotal += $lineTotal;
        }

        $tax = round($subtotal * ($taxRatePercent / 100), 2);
        $serviceCharge = round($subtotal * ($serviceChargeRatePercent / 100), 2);

        $discount = min((float) $discountAmount, $subtotal);
        $total = round($subtotal + $tax + $serviceCharge - $discount, 2);

        return [
            'subtotal' => round($subtotal, 2),
            'tax_amount' => $tax,
            'service_charge_amount' => $serviceCharge,
            'discount_amount' => $discount,
            'total_amount' => $total,
        ];
    }
}
