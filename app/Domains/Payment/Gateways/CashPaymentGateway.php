<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGatewayInterface;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\DTOs\PaymentResultDTO;
use App\Domains\Payment\Models\Payment;
use Illuminate\Support\Str;

class CashPaymentGateway implements PaymentGatewayInterface
{
    public function charge(PaymentDTO $dto): PaymentResultDTO
    {
        return PaymentResultDTO::ok('CASH-'.Str::upper(Str::random(10)));
    }

    public function refund(Payment $payment): PaymentResultDTO
    {
        return PaymentResultDTO::ok('REFUND-'.Str::upper(Str::random(10)), 'Cash refund issued.');
    }
}
