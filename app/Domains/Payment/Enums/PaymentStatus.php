<?php

namespace App\Domains\Payment\Enums;

enum PaymentStatus: string
{
    case Completed = 'completed';
    case Failed = 'failed';
    case Refunded = 'refunded';
}
