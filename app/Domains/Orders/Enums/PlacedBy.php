<?php

namespace App\Domains\Orders\Enums;

enum PlacedBy: string
{
    case Customer = 'customer';
    case Waiter = 'waiter';
}
