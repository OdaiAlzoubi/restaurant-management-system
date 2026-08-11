<?php

namespace App\Domains\Payment\Contracts;

use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\DTOs\PaymentResultDTO;
use App\Domains\Payment\Models\Payment;

interface PaymentGatewayInterface
{
    public function charge(PaymentDTO $dto): PaymentResultDTO;

    public function refund(Payment $payment): PaymentResultDTO;
}
