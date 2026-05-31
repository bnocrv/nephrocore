<?php

namespace App\Modules\NursingSAE\NOC\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\NOC\Enums\NursingOutcomeProgressStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PatientNursingOutcomeEvaluation extends Model
{
    use Auditable, BelongsToUnit;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'session_id', 'patient_nursing_outcome_id', 'nursing_outcome_indicator_id',
        'evaluated_at', 'score', 'previous_score', 'progress_status', 'evaluator_notes', 'created_by',
    ];

    protected $appends = ['display_progress_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $evaluation): string => $evaluation->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['evaluated_at' => 'datetime', 'score' => 'decimal:2', 'previous_score' => 'decimal:2'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'session_id');
    }

    public function patientOutcome(): BelongsTo
    {
        return $this->belongsTo(PatientNursingOutcome::class, 'patient_nursing_outcome_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(NursingOutcomeIndicator::class, 'nursing_outcome_indicator_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function displayProgressStatus(): Attribute
    {
        return Attribute::get(fn (): string => NursingOutcomeProgressStatus::tryFrom((string) $this->progress_status)?->label() ?? 'Não avaliável');
    }
}
