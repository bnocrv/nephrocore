<?php

namespace App\Modules\Scheduling\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SchedulingConflict extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'conflict_type', 'context_type', 'severity', 'title', 'description', 'schedulable_type', 'schedulable_id', 'patient_id', 'professional_id', 'room_id', 'station_id', 'machine_id', 'starts_at', 'ends_at', 'status', 'resolved_at', 'resolved_by', 'resolution_notes', 'metadata', 'created_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $conflict) => $conflict->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'resolved_at' => 'datetime',
            'metadata' => 'array',
            'conflict_type' => SchedulingConflictType::class,
            'context_type' => SchedulingContextType::class,
            'severity' => SchedulingSeverity::class,
            'status' => SchedulingConflictStatus::class,
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', SchedulingConflictStatus::Open->value);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', SchedulingSeverity::Critical->value);
    }

    public function schedulable(): MorphTo
    {
        return $this->morphTo();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DialysisRoom::class, 'room_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class, 'station_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class, 'machine_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
