<?php

namespace App\Shared\Services;

use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AuditLogService
{
    public function record(
        string $action,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $user = null,
    ): void {
        if (! Schema::hasTable('audit_logs')) {
            Log::channel('stack')->info('audit_logs table not available; skipping audit log.', [
                'action' => $action,
                'auditable_type' => $auditable::class,
                'auditable_id' => $auditable->getKey(),
                'user_id' => $user?->getKey(),
            ]);

            return;
        }

        $modelClass = config('rms.audit_log_model');

        $auditLog = new $modelClass;
        $auditLog->fill([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
        ]);
        $auditLog->save();
    }
}
