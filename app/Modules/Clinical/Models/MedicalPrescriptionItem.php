<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\MedicationFrequency;
use App\Modules\Clinical\Enums\PrescriptionItemStatus;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicalPrescriptionItem extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'prescription_id', 'medication_name', 'generic_name', 'therapeutic_class', 'dosage', 'dosage_unit', 'route', 'frequency', 'administration_schedule', 'duration_value', 'duration_unit', 'starts_at', 'ends_at', 'status', 'suspended_at', 'cancelled_at', 'has_interaction_alert', 'has_allergy_alert', 'has_dosage_alert', 'alert_summary', 'instructions', 'nursing_instructions', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['formatted_dosage', 'formatted_frequency', 'has_clinical_alert'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'suspended_at' => 'datetime', 'cancelled_at' => 'datetime', 'has_interaction_alert' => 'boolean', 'has_allergy_alert' => 'boolean', 'has_dosage_alert' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $i) => $i->uuid ??= (string) Str::uuid());
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', PrescriptionItemStatus::Active->value);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescription::class, 'prescription_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function formattedDosage(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->dosage} {$this->dosage_unit}"));
    }

    public function formattedFrequency(): Attribute
    {
        return Attribute::get(fn () => MedicationFrequency::tryFrom((string) $this->frequency)?->label() ?? $this->frequency);
    }

    public function hasClinicalAlert(): Attribute
    {
        return Attribute::get(fn () => $this->has_interaction_alert || $this->has_allergy_alert || $this->has_dosage_alert);
    }
}
