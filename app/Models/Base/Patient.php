<?php

namespace App\Models\Base;

use App\Enums\PatientTreatmentPhase;
use App\Models\Clinical\ClinicalAlert;
use App\Models\Clinical\ClinicalEvolution;
use App\Models\Clinical\ClinicalNote;
use App\Models\Clinical\Exam;
use App\Models\Clinical\MedicalRecord;
use App\Models\Clinical\PatientDocument;
use App\Models\Clinical\Prescription;
use App\Models\Dialysis\DialysisSchedule;
use App\Models\Dialysis\DialysisSession;
use App\Models\User;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Models\PatientClinicalCondition;
use App\Modules\Clinical\Models\PatientRiskFactor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'unit_id',
        'health_insurance_id',
        'health_insurance_provider_id',
        'medical_record_number',
        'full_name',
        'social_name',
        'cpf',
        'sus_card',
        'name',
        'birth_date',
        'gender',
        'marital_status',
        'blood_type',
        'sex',
        'document_number',
        'phone',
        'secondary_phone',
        'email',
        'mother_name',
        'father_name',
        'emergency_contact',
        'emergency_phone',
        'zip_code',
        'address',
        'number',
        'district',
        'city',
        'state',
        'complement',
        'photo',
        'emergency_contact_name',
        'emergency_contact_phone',
        'status',
        'treatment_phase',
        'admission_date',
        'discharge_date',
        'death_date',
        'observations',
        'created_by',
        'updated_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'admission_date' => 'date',
            'discharge_date' => 'date',
            'death_date' => 'date',
            'treatment_phase' => PatientTreatmentPhase::class,
            'is_active' => 'boolean',
        ];
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->social_name ?: ($this->full_name ?: $this->name));
    }

    public function age(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->birth_date?->age);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('is_active', true);
    }

    public function scopeTreatmentPhase(Builder $query, string $phase): Builder
    {
        return $query->where('treatment_phase', $phase);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function healthInsuranceProvider(): BelongsTo
    {
        return $this->belongsTo(HealthInsuranceProvider::class);
    }

    public function healthInsurance(): BelongsTo
    {
        return $this->belongsTo(HealthInsuranceProvider::class, 'health_insurance_id');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function clinicalNotes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class);
    }

    public function clinicalEvolutions(): HasMany
    {
        return $this->hasMany(ClinicalEvolution::class)->latest('created_at');
    }

    public function clinicalAlerts(): HasMany
    {
        return $this->hasMany(ClinicalAlert::class)->latest();
    }

    public function clinicalConditions(): HasMany
    {
        return $this->hasMany(PatientClinicalCondition::class);
    }

    public function activeClinicalConditions(): HasMany
    {
        return $this->clinicalConditions()->active();
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(PatientAllergy::class);
    }

    public function activeAllergies(): HasMany
    {
        return $this->allergies()->active();
    }

    public function riskFactors(): HasMany
    {
        return $this->hasMany(PatientRiskFactor::class);
    }

    public function activeRiskFactors(): HasMany
    {
        return $this->riskFactors()->active();
    }

    public function activeClinicalAlerts(): HasMany
    {
        return $this->clinicalAlerts()->where('is_active', true);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function futurePrescriptions(): HasMany
    {
        return $this->prescriptions()->whereDate('prescribed_at', '>=', now()->toDateString());
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function futureExams(): HasMany
    {
        return $this->exams()->whereDate('requested_at', '>=', now()->toDateString());
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class);
    }

    public function dialysisSessions(): HasMany
    {
        return $this->hasMany(DialysisSession::class);
    }

    public function dialysisSchedules(): HasMany
    {
        return $this->hasMany(DialysisSchedule::class);
    }

    public function futureDialysisSessions(): HasMany
    {
        return $this->dialysisSchedules()->whereDate('scheduled_start_at', '>=', now()->toDateString());
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
