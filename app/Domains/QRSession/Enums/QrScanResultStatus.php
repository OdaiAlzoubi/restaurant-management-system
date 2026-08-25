<?php

namespace App\Domains\QrSession\Enums;

enum QrScanResultStatus: string
{
    case NotFound = 'not_found';

    case Unavailable = 'unavailable';

    case SessionReady = 'session_ready';
}
