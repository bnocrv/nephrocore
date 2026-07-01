<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HemodialysisMonitoringAlert extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_session_id', 'machine_id', 'station_id', 'measurement_id', 'alert_type', 'alert_level', 'title', 'message', 'code', 'source', 'source_payload', 'triggered_at', 'acknowledged_at', 'acknowledged_by', 'resolved_at', 'resolved_by', 'status', 'requires_action', 'action_taken', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_level', 'display_status', 'is_critical', 'duration_open'];

    protected static function booted(): void
    {
        static::creating(fn (self $alert) => $alert->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['source_payload' => 'array', 'triggered_at' => 'datetime', 'acknowledged_at' => 'datetime', 'resolved_at' => 'datetime', 'requires_action' => 'boolean', 'metadata' => 'array'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class);
    }

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSessionMeasurement::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [MonitoringAlertStatus::Open->value, MonitoringAlertStatus::Acknowledged->value]);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('alert_level', MonitoringAlertLevel::Critical->value);
    }

    public function scopeAcknowledged(Builder $query): Builder
    {
        return $query->where('status', MonitoringAlertStatus::Acknowledged->value);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', MonitoringAlertStatus::Resolved->value);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->where('triggered_at', '>=', now()->subDay());
    }

    public function displayLevel(): Attribute
    {
        return Attribute::get(fn (): string => MonitoringAlertLevel::tryFrom((string) $this->alert_level)?->label() ?? 'Alerta');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => MonitoringAlertStatus::tryFrom((string) $this->status)?->label() ?? 'Status');
    }

    public function isCritical(): Attribute
    {
        return Attribute::get(fn (): bool => $this->alert_level === MonitoringAlertLevel::Critical->value);
    }

    public function durationOpen(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->triggered_at ? (int) $this->triggered_at->diffInMinutes($this->resolved_at ?: now()) : null);
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => MonitoringAlertType::tryFrom((string) $this->alert_type)?->label() ?? 'Alerta');
    }
}
