<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\DiagnosisSeverity;
use App\Modules\Clinical\Enums\DiagnosisStatus;
use App\Modules\Clinical\Enums\DiagnosisType;
use App\Modules\Clinical\Enums\DiagnosticCodeSystem;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientDiagnosis extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'medical_record_id', 'episode_id', 'soap_note_id', 'clinical_condition_id',
        'diagnostic_code_reference_id', 'code_system', 'code', 'diagnosis_name', 'diagnosis_description',
        'diagnosis_type', 'status', 'severity', 'chronicity', 'is_primary', 'is_main_nephrology_diagnosis',
        'requires_follow_up', 'follow_up_at', 'requires_alert', 'diagnosed_at', 'confirmed_at', 'ruled_out_at',
        'resolved_at', 'last_reviewed_at', 'evidence', 'clinical_notes', 'treatment_direction',
        'metadata', 'created_by', 'updated_by',
    ];

    protected $appends = ['display_code', 'display_diagnosis', 'human_status', 'human_severity', 'human_type'];

    protected static function booted(): void
    {
        static::creating(fn (self $diagnosis) => $diagnosis->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_main_nephrology_diagnosis' => 'boolean',
            'requires_follow_up' => 'boolean',
            'follow_up_at' => 'datetime',
            'requires_alert' => 'boolean',
            'diagnosed_at' => 'date',
            'confirmed_at' => 'datetime',
            'ruled_out_at' => 'datetime',
            'resolved_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [DiagnosisStatus::RuledOut->value, DiagnosisStatus::Resolved->value, DiagnosisStatus::Inactive->value]);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', DiagnosisStatus::Confirmed->value);
    }

    public function scopeSuspected(Builder $query): Builder
    {
        return $query->where('status', DiagnosisStatus::Suspected->value);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true)->active();
    }

    public function scopeNephrology(Builder $query): Builder
    {
        return $query->where('is_main_nephrology_diagnosis', true)->active();
    }

    public function scopeRequiringAlert(Builder $query): Builder
    {
        return $query->where('requires_alert', true);
    }

    public function scopeByCodeSystem(Builder $query, string $system): Builder
    {
        return $query->where('code_system', $system);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn (Builder $query) => $query
            ->where('diagnosis_name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")
            ->orWhere('diagnosis_description', 'like', "%{$term}%")));
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEpisode::class, 'episode_id');
    }

    public function soapNote(): BelongsTo
    {
        return $this->belongsTo(MedicalSoapNote::class, 'soap_note_id');
    }

    public function clinicalCondition(): BelongsTo
    {
        return $this->belongsTo(PatientClinicalCondition::class, 'clinical_condition_id');
    }

    public function diagnosticCodeReference(): BelongsTo
    {
        return $this->belongsTo(DiagnosticCodeReference::class, 'diagnostic_code_reference_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayCode(): Attribute
    {
        return Attribute::get(fn (): string => $this->code ? strtoupper((string) $this->code_system).' '.$this->code : 'Sem código');
    }

    public function displayDiagnosis(): Attribute
    {
        return Attribute::get(fn (): string => trim(($this->code ? $this->display_code.' · ' : '').$this->diagnosis_name));
    }

    public function humanStatus(): Attribute
    {
        return Attribute::get(fn (): string => DiagnosisStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido');
    }

    public function humanSeverity(): Attribute
    {
        return Attribute::get(fn (): string => DiagnosisSeverity::tryFrom((string) $this->severity)?->label() ?? 'Não definida');
    }

    public function humanType(): Attribute
    {
        return Attribute::get(fn (): string => DiagnosisType::tryFrom((string) $this->diagnosis_type)?->label() ?? 'Diagnóstico');
    }

    public function systemLabel(): string
    {
        return DiagnosticCodeSystem::tryFrom((string) $this->code_system)?->label() ?? 'Sem sistema';
    }
}
