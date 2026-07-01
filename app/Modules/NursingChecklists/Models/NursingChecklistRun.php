<?php

namespace App\Modules\NursingChecklists\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NursingChecklistRun extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_session_id', 'machine_id', 'station_id', 'template_id', 'status', 'started_at', 'completed_at', 'signed_at', 'signed_by', 'notes', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'progress_percent', 'critical_failures_count', 'pending_required_count'];

    protected static function booted(): void
    {
        static::creating(fn (self $run) => $run->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime', 'signed_at' => 'datetime'];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value, NursingChecklistRunStatus::Blocked->value]);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', NursingChecklistRunStatus::Completed->value);
    }

    public function scopeBlocked(Builder $query): Builder
    {
        return $query->where('status', NursingChecklistRunStatus::Blocked->value);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(NursingChecklistTemplate::class, 'template_id');
    }

    public function runItems(): HasMany
    {
        return $this->hasMany(NursingChecklistRunItem::class, 'checklist_run_id')->with('templateItem');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function hemodialysisSession(): BelongsTo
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

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => NursingChecklistRunStatus::tryFrom((string) $this->status)?->label() ?? 'Checklist');
    }

    public function progressPercent(): Attribute
    {
        return Attribute::get(function (): int {
            $items = $this->relationLoaded('runItems') ? $this->runItems : $this->runItems()->get();
            if ($items->count() === 0) {
                return 0;
            }

            return (int) round(($items->whereIn('status', ['completed', 'failed', 'not_applicable'])->count() / $items->count()) * 100);
        });
    }

    public function criticalFailuresCount(): Attribute
    {
        return Attribute::get(fn (): int => $this->runItems->filter(fn (NursingChecklistRunItem $item): bool => $item->is_critical_failure)->count());
    }

    public function pendingRequiredCount(): Attribute
    {
        return Attribute::get(fn (): int => $this->runItems->filter(fn (NursingChecklistRunItem $item): bool => $item->is_required_pending)->count());
    }
}
