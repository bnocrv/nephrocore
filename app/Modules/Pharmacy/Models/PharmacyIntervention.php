<?php

namespace App\Modules\Pharmacy\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Pharmacy\Enums\PharmacyInterventionStatus;
use App\Modules\Pharmacy\Enums\PharmacyInterventionType;
use App\Modules\Pharmacy\Enums\PharmacyRiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PharmacyIntervention extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'prescription_id', 'prescription_item_id', 'review_id', 'intervention_type', 'severity', 'status', 'title', 'description', 'recommendation', 'outcome', 'accepted', 'responded_at', 'responded_by', 'created_by', 'updated_by', 'metadata'];

    protected function casts(): array
    {
        return ['accepted' => 'boolean', 'responded_at' => 'datetime', 'metadata' => 'array', 'intervention_type' => PharmacyInterventionType::class, 'severity' => PharmacyRiskLevel::class, 'status' => PharmacyInterventionStatus::class];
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

    public function prescriptionItem(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescriptionItem::class, 'prescription_item_id');
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(PharmacyPrescriptionReview::class, 'review_id');
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }
}
