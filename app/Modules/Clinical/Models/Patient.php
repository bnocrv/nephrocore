<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Compliance\Models\DigitalSignatureRequest;
use App\Modules\Compliance\Models\SignedDocument;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcomeEvaluation;
use App\Modules\Sus\Models\SusApac;
use App\Modules\Sus\Models\SusGloss;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $table = 'patients';

    protected $fillable = [
        'uuid', 'unit_id', 'registration_number', 'medical_record_number', 'full_name', 'social_name', 'name',
        'birth_date', 'gender', 'sex', 'marital_status', 'cpf', 'document_number', 'rg', 'rg_issuer',
        'nationality', 'birth_place', 'mother_name', 'father_name', 'email', 'phone', 'mobile_phone',
        'secondary_phone', 'zipcode', 'zip_code', 'street', 'address', 'number', 'complement', 'district',
        'city', 'state', 'country', 'blood_type', 'rh_factor', 'weight', 'height', 'allergies',
        'comorbidities', 'observations', 'status', 'active', 'is_active', 'deceased_at', 'death_date',
        'lgpd_consent', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact',
        'emergency_phone', 'metadata', 'created_by', 'updated_by',
    ];

    protected $appends = ['formatted_cpf', 'age', 'formatted_phone', 'display_name'];

    protected static function booted(): void
    {
        static::creating(function (self $patient): void {
            $patient->uuid ??= (string) Str::uuid();
            $patient->name ??= $patient->full_name;
            $patient->medical_record_number ??= $patient->registration_number;
            $patient->document_number ??= $patient->cpf;
            $patient->sex ??= $patient->gender;
            $patient->is_active = $patient->active ?? $patient->is_active ?? true;
        });

        static::saving(function (self $patient): void {
            $patient->name = $patient->full_name;
            $patient->medical_record_number = $patient->registration_number;
            $patient->document_number = $patient->cpf;
            $patient->sex = $patient->gender;
            $patient->secondary_phone = $patient->mobile_phone;
            $patient->zip_code = $patient->zipcode;
            $patient->address = $patient->street;
            $patient->emergency_contact = $patient->emergency_contact_name;
            $patient->emergency_phone = $patient->emergency_contact_phone;
            $patient->is_active = (bool) $patient->active;
            $patient->death_date = $patient->deceased_at;
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'deceased_at' => 'datetime',
            'death_date' => 'date',
            'active' => 'boolean',
            'is_active' => 'boolean',
            'lgpd_consent' => 'boolean',
            'metadata' => 'array',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PatientStatus::Active->value)->where('active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', PatientStatus::Inactive->value)->orWhere('active', false);
    }

    public function scopeDeceased(Builder $query): Builder
    {
        return $query->where('status', PatientStatus::Deceased->value)->orWhereNotNull('deceased_at');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $clean = preg_replace('/\D+/', '', (string) $term);

        return $query->when($term, fn (Builder $query) => $query->where(function (Builder $query) use ($term, $clean): void {
            $query->where('full_name', 'like', "%{$term}%")
                ->orWhere('social_name', 'like', "%{$term}%")
                ->orWhere('registration_number', 'like', "%{$term}%")
                ->orWhere('medical_record_number', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('mobile_phone', 'like', "%{$term}%");

            if ($clean !== '') {
                $query->orWhere('cpf', 'like', "%{$clean}%")
                    ->orWhere('document_number', 'like', "%{$clean}%");
            }
        }));
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function insurances(): HasMany
    {
        return $this->hasMany(PatientInsurance::class);
    }

    public function activeInsurances(): HasMany
    {
        return $this->insurances()->where('active', true);
    }

    public function medicalAppointments(): HasMany
    {
        return $this->hasMany(MedicalAppointment::class);
    }

    public function susApacs(): HasMany
    {
        return $this->hasMany(SusApac::class);
    }

    public function susGlosses(): HasMany
    {
        return $this->hasMany(SusGloss::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class);
    }

    public function activeDocuments(): HasMany
    {
        return $this->documents()->where('active', true);
    }

    public function timelineEvents(): HasMany
    {
        return $this->hasMany(PatientTimelineEvent::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(PatientContact::class);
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

    public function portalAccount(): HasOne
    {
        return $this->hasOne(PatientPortalAccount::class);
    }

    public function electronicMedicalRecord(): HasOne
    {
        return $this->hasOne(ElectronicMedicalRecord::class)->latestOfMany();
    }

    public function medicalSoapNotes(): HasMany
    {
        return $this->hasMany(MedicalSoapNote::class);
    }

    public function multidisciplinaryNotes(): HasMany
    {
        return $this->hasMany(MultidisciplinaryNote::class);
    }

    public function medicalPrescriptions(): HasMany
    {
        return $this->hasMany(MedicalPrescription::class);
    }

    public function examRequests(): HasMany
    {
        return $this->hasMany(ExamRequest::class);
    }

    public function examRequestItems(): HasMany
    {
        return $this->hasMany(ExamRequestItem::class);
    }

    public function examResultAttachments(): HasMany
    {
        return $this->hasMany(ExamResultAttachment::class);
    }

    public function nursingSAERecords(): HasMany
    {
        return $this->hasMany(NursingSAERecord::class);
    }

    public function nursingOutcomes(): HasMany
    {
        return $this->hasMany(PatientNursingOutcome::class);
    }

    public function nursingOutcomeEvaluations(): HasMany
    {
        return $this->hasMany(PatientNursingOutcomeEvaluation::class);
    }

    public function hemodialysisSessions(): HasMany
    {
        return $this->hasMany(HemodialysisSession::class);
    }

    public function dialysisPrescriptions(): HasMany
    {
        return $this->hasMany(DialysisPrescription::class);
    }

    public function currentDialysisPrescription(): HasOne
    {
        return $this->hasOne(DialysisPrescription::class)->where('is_current', true)->latestOfMany();
    }

    public function digitalSignatureRequests(): HasMany
    {
        return $this->hasMany(DigitalSignatureRequest::class);
    }

    public function signedDocuments(): HasMany
    {
        return $this->hasMany(SignedDocument::class);
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(PatientDiagnosis::class);
    }

    public function activeDiagnoses(): HasMany
    {
        return $this->diagnoses()->active();
    }

    public function primaryDiagnosis(): HasOne
    {
        return $this->hasOne(PatientDiagnosis::class)->where('is_primary', true)->active()->latestOfMany();
    }

    public function nephrologyDiagnoses(): HasMany
    {
        return $this->diagnoses()->nephrology();
    }

    public function activeContacts(): HasMany
    {
        return $this->contacts()->where('active', true);
    }

    public function primaryContact(): HasMany
    {
        return $this->activeContacts()->where('is_primary', true);
    }

    public function emergencyContacts(): HasMany
    {
        return $this->activeContacts()->where('is_emergency_contact', true);
    }

    public function legalResponsibles(): HasMany
    {
        return $this->activeContacts()->where('is_legal_responsible', true);
    }

    public function financialResponsibles(): HasMany
    {
        return $this->activeContacts()->where('is_financial_responsible', true);
    }

    public function caregivers(): HasMany
    {
        return $this->activeContacts()->where('is_caregiver', true);
    }

    public function authorizedCompanions(): HasMany
    {
        return $this->activeContacts()->where('is_authorized_companion', true);
    }

    public function formattedCpf(): Attribute
    {
        return Attribute::get(function (): ?string {
            $cpf = preg_replace('/\D+/', '', (string) $this->cpf);

            return strlen($cpf) === 11 ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf) : $this->cpf;
        });
    }

    public function age(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->birth_date?->age);
    }

    public function formattedPhone(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->mobile_phone ?: $this->phone);
    }

    public function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->social_name ?: $this->full_name);
    }

    public function statusLabel(): string
    {
        return PatientStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido';
    }

    public function genderLabel(): string
    {
        return PatientGender::tryFrom((string) $this->gender)?->label() ?? 'Não informado';
    }
}
