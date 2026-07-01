<?php

namespace App\Modules\Compliance\Services;

use App\Models\Audit\AuditLog;
use App\Modules\Compliance\Enums\AuditSeverity;
use App\Modules\Compliance\Enums\AuditStatus;
use App\Modules\Compliance\Support\AuditSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    public function log(array $payload): ?AuditLog
    {
        try {
            $request = $payload['request'] ?? request();
            $auditable = $payload['auditable'] ?? null;
            $subject = $payload['subject'] ?? null;
            $event = $payload['event'] ?? $payload['action'] ?? 'system.event';

            return AuditLog::query()->create([
                'uuid' => (string) Str::uuid(),
                'user_id' => array_key_exists('user_id', $payload) ? $payload['user_id'] : Auth::id(),
                'session_id' => $payload['session_id'] ?? ($request instanceof Request && $request->hasSession() ? $request->session()->getId() : null),
                'module' => $payload['module'] ?? $this->moduleFromEvent($event),
                'action' => $payload['action'] ?? $this->actionFromEvent($event),
                'event' => $event,
                'auditable_type' => $auditable instanceof Model ? $auditable->getMorphClass() : ($payload['auditable_type'] ?? null),
                'auditable_id' => $auditable instanceof Model ? $auditable->getKey() : ($payload['auditable_id'] ?? null),
                'subject_type' => $subject instanceof Model ? $subject->getMorphClass() : ($payload['subject_type'] ?? null),
                'subject_id' => $subject instanceof Model ? $subject->getKey() : ($payload['subject_id'] ?? null),
                'entity_type' => $auditable instanceof Model ? $auditable->getMorphClass() : ($payload['auditable_type'] ?? null),
                'entity_id' => $auditable instanceof Model ? $auditable->getKey() : ($payload['auditable_id'] ?? null),
                'severity' => $this->enumValue($payload['severity'] ?? AuditSeverity::Info),
                'status' => $this->enumValue($payload['status'] ?? AuditStatus::Success),
                'description' => $payload['description'] ?? str($event)->replace('.', ' ')->headline()->toString(),
                'old_values' => AuditSanitizer::clean($payload['old_values'] ?? []),
                'new_values' => AuditSanitizer::clean($payload['new_values'] ?? []),
                'metadata' => AuditSanitizer::clean($payload['metadata'] ?? []),
                'ip_address' => $payload['ip_address'] ?? ($request instanceof Request ? $request->ip() : null),
                'user_agent' => $payload['user_agent'] ?? ($request instanceof Request ? $request->userAgent() : null),
                'route_name' => $payload['route_name'] ?? ($request instanceof Request ? $request->route()?->getName() : null),
                'url' => $payload['url'] ?? ($request instanceof Request ? $request->fullUrl() : null),
                'method' => $payload['method'] ?? ($request instanceof Request ? $request->method() : null),
                'source' => $payload['source'] ?? (app()->runningInConsole() ? 'cli' : 'web'),
                'occurred_at' => $payload['occurred_at'] ?? now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    public function info(string $event, ?Model $auditable = null, array $metadata = [], ?Request $request = null): ?AuditLog
    {
        return $this->log(compact('event', 'auditable', 'metadata', 'request'));
    }

    public function warning(string $event, ?Model $auditable = null, array $metadata = [], ?Request $request = null): ?AuditLog
    {
        return $this->log(compact('event', 'auditable', 'metadata', 'request') + ['severity' => AuditSeverity::Warning]);
    }

    public function critical(string $event, ?Model $auditable = null, array $metadata = [], ?Request $request = null): ?AuditLog
    {
        return $this->log(compact('event', 'auditable', 'metadata', 'request') + ['severity' => AuditSeverity::Critical]);
    }

    public function success(string $event, ?Model $auditable = null, array $metadata = [], ?Request $request = null): ?AuditLog
    {
        return $this->log(compact('event', 'auditable', 'metadata', 'request') + ['status' => AuditStatus::Success]);
    }

    public function failed(string $event, ?Model $auditable = null, array $metadata = [], ?Request $request = null): ?AuditLog
    {
        return $this->log(compact('event', 'auditable', 'metadata', 'request') + ['status' => AuditStatus::Failed, 'severity' => AuditSeverity::Warning]);
    }

    public function blocked(string $event, ?Model $auditable = null, array $metadata = [], ?Request $request = null): ?AuditLog
    {
        return $this->log(compact('event', 'auditable', 'metadata', 'request') + ['status' => AuditStatus::Blocked, 'severity' => AuditSeverity::Warning]);
    }

    public function forModel(Model $model, string $event, array $oldValues = [], array $newValues = [], ?Request $request = null): ?AuditLog
    {
        return $this->log([
            'event' => $event,
            'auditable' => $model,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'request' => $request,
        ]);
    }

    private function moduleFromEvent(string $event): string
    {
        return str($event)->before('.')->replace('_', '-')->toString() ?: 'system';
    }

    private function actionFromEvent(string $event): string
    {
        return str($event)->after('.')->replace('.', '_')->toString() ?: $event;
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum ? $value->value : (string) $value;
    }
}
