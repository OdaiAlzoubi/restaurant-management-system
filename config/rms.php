<?php

use App\Domains\Reporting\Models\AuditLog;

return [

    'qr_session' => [
        'ttl_minutes' => 180,
    ],

    'order_number_prefix' => 'RMS',

    'default_tax_rate' => 0,

    'default_service_charge_rate' => 0,

    'audit_log_model' => AuditLog::class,

    'qr' => [
        'public_route_prefix' => 'qr',
        'token_length' => 48,
        'format' => 'png',
    ],

    'locales' => [
        'supported' => ['en', 'ar'],
        'default' => 'en',
    ],

];
