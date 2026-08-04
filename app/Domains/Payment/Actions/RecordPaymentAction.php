<?php

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Services\PaymentService;

class RecordPaymentAction
{
    public function __construct(private PaymentService $service)
    {
    }

    public function record(PaymentDTO $dto): Payment
    {
        return $this->service->process($dto);
    }
}