<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\DialysisPrescriptionAnticoagulationType;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisPrescription extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'vascular_access_id', 'prescription_number', 'title', 'status', 'version', 'is_current', 'prescribed_at', 'valid_from', 'valid_until', 'reviewed_at', 'session_duration_minutes', 'sessions_per_week', 'dry_weight', 'target_ultrafiltration', 'blood_flow_rate', 'dialysate_flow_rate', 'dialyzer', 'dialyzer_surface_area', 'dialyzer_membrane', 'bloodline_type', 'sodium', 'potassium', 'calcium', 'bicarbonate', 'magnesium', 'glucose', 'dialysate_temperature', 'conductivity', 'anticoagulation_type', 'heparin_initial_dose', 'heparin_maintenance_dose', 'heparin_stop_before_end_minutes', 'anticoagulation_notes', 'nursing_instructions', 'medical_instructions', 'restrictions', 'clinical_alerts', 'requires_medical_review', 'finalized_at', 'finalized_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'prescription_summary', 'bath_summary', 'anticoagulation_summary', 'is_valid_today'];

    protected static function booted(): void
    {
        static::creating(fn (self $prescription) => $prescription->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'prescribed_at' => 'datetime',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'reviewed_at' => 'datetime',
            'finalized_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_current' => 'boolean',
            'requires_medical_review' => 'boolean',
            'dry_weight' => 'decimal:2',
            'target_ultrafiltration' => 'decimal:2',
            'dialyzer_surface_area' => 'decimal:2',
            'sodium' => 'decimal:2',
            'potassium' => 'decimal:2',
            'calcium' => 'decimal:2',
            'bicarbonate' => 'decimal:2',
            'magnesium' => 'decimal:2',
            'glucose' => 'decimal:2',
            'dialysate_temperature' => 'decimal:1',
            'conductivity' => 'decimal:2',
            'heparin_initial_dose' => 'decimal:2',
            'heparin_maintenance_dose' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function sessionApplications(): HasMany
    {
        return $this->hasMany(HemodialysisSessionPrescription::class);
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', DialysisPrescriptionStatus::Active->value);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', DialysisPrescriptionStatus::Draft->value);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('valid_until')->whereDate('valid_until', '<', today());
    }

    public function scopeRequiringReview(Builder $query): Builder
    {
        return $query->where('requires_medical_review', true);
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => DialysisPrescriptionStatus::tryFrom((string) $this->status)?->label() ?? 'Prescrição');
    }

    public function prescriptionSummary(): Attribute
    {
        return Attribute::get(fn (): string => "{$this->session_duration_minutes} min · QB ".($this->blood_flow_rate ?: '-').' · QD '.($this->dialysate_flow_rate ?: '-'));
    }

    public function bathSummary(): Attribute
    {
        return Attribute::get(fn (): string => 'Na '.($this->sodium ?: '-').' · K '.($this->potassium ?: '-').' · Ca '.($this->calcium ?: '-').' · Bic '.($this->bicarbonate ?: '-'));
    }

    public function anticoagulationSummary(): Attribute
    {
        return Attribute::get(fn (): string => DialysisPrescriptionAnticoagulationType::tryFrom((string) $this->anticoagulation_type)?->label() ?? 'Anticoagulação');
    }

    public function isValidToday(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status === DialysisPrescriptionStatus::Active->value && $this->valid_from?->lte(today()) && (! $this->valid_until || $this->valid_until->gte(today())));
    }

    public function snapshot(): array
    {
        return $this->only(['prescription_number', 'version', 'session_duration_minutes', 'sessions_per_week', 'dry_weight', 'target_ultrafiltration', 'blood_flow_rate', 'dialysate_flow_rate', 'dialyzer', 'dialyzer_surface_area', 'dialyzer_membrane', 'bloodline_type', 'sodium', 'potassium', 'calcium', 'bicarbonate', 'magnesium', 'glucose', 'dialysate_temperature', 'conductivity', 'anticoagulation_type', 'heparin_initial_dose', 'heparin_maintenance_dose', 'heparin_stop_before_end_minutes', 'anticoagulation_notes', 'nursing_instructions', 'medical_instructions', 'restrictions', 'clinical_alerts']);
    }
}
