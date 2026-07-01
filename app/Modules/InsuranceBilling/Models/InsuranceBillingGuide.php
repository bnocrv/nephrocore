<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingGuideStatus;
use App\Modules\InsuranceBilling\Enums\TissGuideType;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceBillingGuide extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'batch_id', 'patient_id', 'insurance_provider_id', 'insurance_plan_id', 'authorization_id', 'medical_record_id', 'hemodialysis_session_id', 'appointment_id', 'guide_number', 'provider_guide_number', 'operator_guide_number', 'guide_type', 'status', 'issued_at', 'service_date', 'submitted_at', 'authorized_at', 'cancelled_at', 'total_amount', 'approved_amount', 'glossed_amount', 'tiss_payload', 'validation_errors', 'clinical_indication', 'notes', 'cancellation_reason', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['guide_type' => TissGuideType::class, 'status' => InsuranceBillingGuideStatus::class, 'issued_at' => 'datetime', 'service_date' => 'datetime', 'cancelled_at' => 'datetime', 'total_amount' => 'decimal:2', 'approved_amount' => 'decimal:2', 'glossed_amount' => 'decimal:2', 'tiss_payload' => 'array', 'validation_errors' => 'array', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingBatch::class, 'batch_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InsuranceBillingGuideItem::class, 'guide_id');
    }

    public function glosses(): HasMany
    {
        return $this->hasMany(InsuranceBillingGloss::class, 'guide_id');
    }

    public function hemodialysisSession(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(MedicalAppointment::class, 'appointment_id');
    }
}
