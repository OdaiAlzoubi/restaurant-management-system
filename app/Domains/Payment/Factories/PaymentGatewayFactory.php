<?php

namespace App\Domains\Payment\Factories;

use App\Domains\Payment\Contracts\PaymentGatewayInterface;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Gateways\CashPaymentGateway;
use App\Domains\Payment\Gateways\ManualCardPaymentGateway;

class PaymentGatewayFactory
{
    public function __construct(
        private CashPaymentGateway $cash,
        private ManualCardPaymentGateway $card,
    ) {
    }

    public function make(PaymentMethod $method): PaymentGatewayInterface
    {
        return match ($method) {
            PaymentMethod::Cash => $this->cash,
            PaymentMethod::Card => $this->card,
        };
    }
}