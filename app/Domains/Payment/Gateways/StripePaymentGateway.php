<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGatewayInterface;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\DTOs\PaymentResultDTO;
use App\Domains\Payment\Models\Payment;
use LogicException;

/**
 * Live Stripe integration stub — interface-complete, NOT wired to any route.
 *
 * Future-proofing (see docs/roadmap.md): wire this into
 * PaymentGatewayFactory::make() alongside a new PaymentMethod and use the
 * Stripe PHP SDK to perform the real charge. No other domain code changes.
 */
class StripePaymentGateway implements PaymentGatewayInterface
{
    public function charge(PaymentDTO $dto): PaymentResultDTO
    {
        throw new LogicException('Stripe gateway is stubbed and not enabled. Live wiring is a Phase 13 roadmap item.');
    }

    public function refund(Payment $payment): PaymentResultDTO
    {
        throw new LogicException('Stripe gateway is stubbed and not enabled. Live wiring is a Phase 13 roadmap item.');
    }
}
