<?php

namespace App\Domains\Payment\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Contracts\PaymentGatewayInterface;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\DTOs\PaymentResultDTO;
use App\Domains\Payment\Events\PaymentCompleted;
use App\Domains\Payment\Exceptions\CannotPayOrderException;
use App\Domains\Payment\Factories\PaymentGatewayFactory;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Models\PaymentGatewayLog;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private PaymentGatewayFactory $gateways)
    {
    }

    public function process(PaymentDTO $dto): Payment
    {
        return DB::transaction(function () use ($dto) {
            $this->assertPayable($dto->order);

            $gateway = $this->gateways->make($dto->method);

            $result = $gateway->charge($dto);

            $payment = Payment::create([
                'restaurant_id' => $dto->order->restaurant_id,
                'branch_id' => $dto->order->branch_id,
                'order_id' => $dto->order->id,
                'amount' => $dto->order->total_amount,
                'method' => $dto->method->value,
                'status' => $result->status->value,
                'gateway' => $dto->method->value,
                'reference' => $result->reference,
                'note' => $dto->note,
                'cashier_id' => $dto->cashierId,
                'paid_at' => now(),
            ]);

            $this->logGatewayCall($payment, $dto, $result);

            if ($result->success) {
                PaymentCompleted::dispatch($payment, $dto->order);
            }

            return $payment;
        });
    }

    private function assertPayable(Order $order): void
    {
        if ($order->status->value === 'cancelled') {
            throw new CannotPayOrderException('A cancelled order cannot be paid.');
        }

        if (Payment::where('order_id', $order->id)->where('status', 'completed')->exists()) {
            throw new CannotPayOrderException('This order has already been paid.');
        }
    }

    private function logGatewayCall(Payment $payment, PaymentDTO $dto, PaymentResultDTO $result): void
    {
        PaymentGatewayLog::create([
            'payment_id' => $payment->id,
            'gateway' => $dto->method->value,
            'status' => $result->status->value,
            'request_payload' => [
                'order_id' => $dto->order->id,
                'amount' => $dto->order->total_amount,
                'method' => $dto->method->value,
            ],
            'response_payload' => [
                'success' => $result->success,
                'reference' => $result->reference,
                'message' => $result->message,
            ],
            'message' => $result->message,
        ]);
    }
}