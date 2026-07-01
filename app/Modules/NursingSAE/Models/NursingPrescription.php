<?php

namespace App\Modules\NursingSAE\Models;

use App\Models\User;
use App\Modules\NursingSAE\Enums\NursingPrescriptionStatus;
use App\Modules\NursingSAE\NIC\Models\NursingPrescriptionNicLink;
use App\Modules\NursingSAE\NOC\Models\PatientNursingOutcome;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NursingPrescription extends Model
{
    protected $fillable = ['sae_record_id', 'care_plan_id', 'intervention', 'frequency', 'instructions', 'starts_at', 'ends_at', 'status', 'prescribed_by'];

    protected $appends = ['display_status', 'last_check_status'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(NursingSAERecord::class, 'sae_record_id');
    }

    public function carePlan(): BelongsTo
    {
        return $this->belongsTo(NursingCarePlan::class, 'care_plan_id');
    }

    public function prescribedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(NursingInterventionCheck::class, 'prescription_id');
    }

    public function nicLink(): HasOne
    {
        return $this->hasOne(NursingPrescriptionNicLink::class, 'nursing_prescription_id');
    }

    public function nocOutcomes(): HasMany
    {
        return $this->hasMany(PatientNursingOutcome::class, 'nursing_intervention_id');
    }

    public function latestCheck(): HasOne
    {
        return $this->hasOne(NursingInterventionCheck::class, 'prescription_id')->latestOfMany('checked_at');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => NursingPrescriptionStatus::tryFrom((string) $this->status)?->label() ?? 'Ativa');
    }

    public function lastCheckStatus(): Attribute
    {
        return Attribute::get(fn () => $this->latestCheck?->display_status ?? 'Pendente');
    }
}
