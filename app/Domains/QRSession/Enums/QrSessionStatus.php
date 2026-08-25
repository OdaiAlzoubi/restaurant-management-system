<?php

namespace App\Domains\QrSession\Enums;

enum QrSessionStatus: string
{
    case Active = 'active';

    case Expired = 'expired';

    case Closed = 'closed';
}
