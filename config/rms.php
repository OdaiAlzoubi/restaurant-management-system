<?php

use App\Domains\Reporting\Models\AuditLog;

return [

    'qr_session_ttl_minutes' => 180,

    'order_number_prefix' => 'RMS',

    'default_tax_rate' => 0,

    'default_service_charge_rate' => 0,

    'audit_log_model' => AuditLog::class,

];
