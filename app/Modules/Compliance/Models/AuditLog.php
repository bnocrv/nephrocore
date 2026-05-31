<?php

namespace App\Modules\Compliance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'session_id',
        'module',
        'action',
        'event',
        'auditable_type',
        'auditable_id',
        'subject_type',
        'subject_id',
        'severity',
        'status',
        'description',
        'old_values',
        'new_values',
        'metadata',
        'ip_address',
        'user_agent',
        'route_name',
        'url',
        'method',
        'source',
        'occurred_at',
        'entity_type',
        'entity_id',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeByUser(Builder $query, int|string|null $userId): Builder
    {
        return $query->when($userId, fn (Builder $query) => $query->where('user_id', $userId));
    }

    public function scopeByModule(Builder $query, ?string $module): Builder
    {
        return $query->when($module, fn (Builder $query) => $query->where('module', $module));
    }

    public function scopeByAction(Builder $query, ?string $action): Builder
    {
        return $query->when($action, fn (Builder $query) => $query->where('action', $action));
    }

    public function scopeBySeverity(Builder $query, ?string $severity): Builder
    {
        return $query->when($severity, fn (Builder $query) => $query->where('severity', $severity));
    }

    public function scopeByStatus(Builder $query, ?string $status): Builder
    {
        return $query->when($status, fn (Builder $query) => $query->where('status', $status));
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->latest('occurred_at');
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', 'critical');
    }

    public function scopeBetweenDates(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $query) => $query->whereDate('occurred_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('occurred_at', '<=', $to));
    }
}
