<?php

namespace App\Services\Audit;

use App\Models\Audit\AuditLog;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function record(string $action, ?Model $auditable = null, array $oldValues = [], array $newValues = [], ?Request $request = null): AuditLog
    {
        return $this->auditLogger->log([
            'event' => $action,
            'auditable' => $auditable,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'request' => $request,
            'status' => str_contains($action, 'blocked') ? 'blocked' : (str_contains($action, 'failed') ? 'failed' : 'success'),
            'severity' => str_contains($action, 'blocked') || str_contains($action, 'failed') ? 'warning' : 'info',
        ]) ?? new AuditLog();
    }
}
