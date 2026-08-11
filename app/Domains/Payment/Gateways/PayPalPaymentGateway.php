<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGatewayInterface;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\DTOs\PaymentResultDTO;
use App\Domains\Payment\Models\Payment;
use LogicException;

/**
 * Live PayPal integration stub — interface-complete, NOT wired to any route.
 *
 * Future-proofing (see docs/roadmap.md): wire this into
 * PaymentGatewayFactory::make() alongside a new PaymentMethod and use the
 * PayPal REST SDK to perform the real payment. No other domain code changes.
 */
class PayPalPaymentGateway implements PaymentGatewayInterface
{
    public function charge(PaymentDTO $dto): PaymentResultDTO
    {
        throw new LogicException('PayPal gateway is stubbed and not enabled. Live wiring is a Phase 13 roadmap item.');
    }

    public function refund(Payment $payment): PaymentResultDTO
    {
        throw new LogicException('PayPal gateway is stubbed and not enabled. Live wiring is a Phase 13 roadmap item.');
    }
}
