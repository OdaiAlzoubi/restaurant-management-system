<?php

namespace App\Domains\Payment\DTOs;

use App\Domains\Payment\Enums\PaymentStatus;
use App\Shared\DTOs\BaseDTO;

class PaymentResultDTO extends BaseDTO
{
    public function __construct(
        public readonly bool $success,
        public readonly string $reference,
        public readonly PaymentStatus $status,
        public readonly string $message,
    ) {
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'message' => $this->message,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            success: (bool) ($data['success'] ?? false),
            reference: (string) ($data['reference'] ?? ''),
            status: PaymentStatus::from($data['status'] ?? PaymentStatus::Failed->value),
            message: (string) ($data['message'] ?? ''),
        );
    }

    public static function ok(string $reference, string $message = 'Payment completed.'): static
    {
        return new static(
            success: true,
            reference: $reference,
            status: PaymentStatus::Completed,
            message: $message,
        );
    }

    public static function failed(string $message): static
    {
        return new static(
            success: false,
            reference: '',
            status: PaymentStatus::Failed,
            message: $message,
        );
    }
}