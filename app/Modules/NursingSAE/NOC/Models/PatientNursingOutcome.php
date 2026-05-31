<?php

namespace App\Modules\NursingSAE\NOC\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Models\NursingDiagnosis;
use App\Modules\NursingSAE\Models\NursingPrescription;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientNursingOutcome extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'session_id', 'nursing_diagnosis_id', 'nursing_intervention_id',
        'nursing_outcome_id', 'status', 'baseline_score', 'target_score', 'current_score', 'started_at',
        'target_date', 'achieved_at', 'notes', 'created_by', 'updated_by',
    ];

    protected $appends = ['display_status', 'progress_percentage'];

    protected static function booted(): void
    {
        static::creating(fn (self $outcome): string => $outcome->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'baseline_score' => 'decimal:2',
            'target_score' => 'decimal:2',
            'current_score' => 'decimal:2',
            'started_at' => 'datetime',
            'target_date' => 'date',
            'achieved_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', NursingOutcomeStatus::Active->value);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'session_id');
    }

    public function nursingDiagnosis(): BelongsTo
    {
        return $this->belongsTo(NursingDiagnosis::class);
    }

    public function nursingIntervention(): BelongsTo
    {
        return $this->belongsTo(NursingPrescription::class, 'nursing_intervention_id');
    }

    public function outcome(): BelongsTo
    {
        return $this->belongsTo(NursingOutcome::class, 'nursing_outcome_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(PatientNursingOutcomeEvaluation::class);
    }

    public function latestEvaluation(): HasOne
    {
        return $this->hasOne(PatientNursingOutcomeEvaluation::class)->latestOfMany('evaluated_at');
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
        return Attribute::get(fn (): string => NursingOutcomeStatus::tryFrom((string) $this->status)?->label() ?? 'Ativo');
    }

    public function progressPercentage(): Attribute
    {
        return Attribute::get(function (): ?float {
            if ($this->baseline_score === null || $this->target_score === null || $this->current_score === null) {
                return null;
            }

            $baseline = (float) $this->baseline_score;
            $target = (float) $this->target_score;
            $current = (float) $this->current_score;
            $distance = $target - $baseline;

            return $distance == 0.0 ? null : round(max(0, min(100, (($current - $baseline) / $distance) * 100)), 2);
        });
    }
}
