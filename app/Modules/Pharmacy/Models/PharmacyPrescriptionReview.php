<?php

namespace App\Modules\Pharmacy\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Pharmacy\Enums\PharmacyReviewStatus;
use App\Modules\Pharmacy\Enums\PharmacyRiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PharmacyPrescriptionReview extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'prescription_id', 'status', 'risk_level', 'reviewed_at', 'reviewed_by', 'clinical_notes', 'pharmacist_notes', 'has_allergy_alert', 'has_interaction_alert', 'has_dosage_alert', 'approved_for_dispensation', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'has_allergy_alert' => 'boolean', 'has_interaction_alert' => 'boolean', 'has_dosage_alert' => 'boolean', 'approved_for_dispensation' => 'boolean', 'metadata' => 'array', 'status' => PharmacyReviewStatus::class, 'risk_level' => PharmacyRiskLevel::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescription::class, 'prescription_id');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(PharmacyIntervention::class, 'review_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
