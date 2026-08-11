<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGatewayInterface;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\DTOs\PaymentResultDTO;
use App\Domains\Payment\Models\Payment;
use Illuminate\Support\Str;

class ManualCardPaymentGateway implements PaymentGatewayInterface
{
    public function charge(PaymentDTO $dto): PaymentResultDTO
    {
        return PaymentResultDTO::ok('CARD-'.Str::upper(Str::random(10)), 'Card terminal confirmed.');
    }

    public function refund(Payment $payment): PaymentResultDTO
    {
        return PaymentResultDTO::ok('CARD-REFUND-'.Str::upper(Str::random(10)), 'Card refund initiated.');
    }
}
