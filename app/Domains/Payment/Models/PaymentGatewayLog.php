<?php

namespace App\Domains\Payment\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGatewayLog extends Model
{
    protected $fillable = [
        'payment_id',
        'gateway',
        'status',
        'request_payload',
        'response_payload',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
        ];
    }
}
