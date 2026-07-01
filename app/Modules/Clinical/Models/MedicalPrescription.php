<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicalPrescription extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'episode_id', 'medical_record_entry_id', 'prescription_number', 'title', 'status', 'prescription_type', 'prescribed_at', 'starts_at', 'ends_at', 'is_important', 'has_alert', 'alert_summary', 'finalized_at', 'finalized_by', 'signed_at', 'signed_by', 'suspended_at', 'suspended_by', 'cancelled_at', 'cancelled_by', 'general_instructions', 'clinical_notes', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_type', 'can_be_edited', 'is_finalized', 'has_clinical_alert'];

    protected function casts(): array
    {
        return ['prescribed_at' => 'datetime', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'finalized_at' => 'datetime', 'signed_at' => 'datetime', 'suspended_at' => 'datetime', 'cancelled_at' => 'datetime', 'is_important' => 'boolean', 'has_alert' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $p) => $p->uuid ??= (string) Str::uuid());
    }

    public function scopeDraft(Builder $q): Builder
    {
        return $q->where('status', MedicalPrescriptionStatus::Draft->value);
    }

    public function scopeFinalized(Builder $q): Builder
    {
        return $q->where('status', MedicalPrescriptionStatus::Finalized->value);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', MedicalPrescriptionStatus::Finalized->value)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function scopeSuspended(Builder $q): Builder
    {
        return $q->where('status', MedicalPrescriptionStatus::Suspended->value);
    }

    public function scopeImportant(Builder $q): Builder
    {
        return $q->where('is_important', true);
    }

    public function scopeRequiringAttention(Builder $q): Builder
    {
        return $q->where('has_alert', true)->orWhere('is_important', true);
    }

    public function scopeByType(Builder $q, string $type): Builder
    {
        return $q->where('prescription_type', $type);
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('finalized_at')->orderByDesc('created_at')->orderByDesc('id');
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

    public function medicalRecordEntry(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEntry::class, 'medical_record_entry_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MedicalPrescriptionItem::class, 'prescription_id');
    }

    public function pharmacyReviews(): HasMany
    {
        return $this->hasMany(PharmacyPrescriptionReview::class, 'prescription_id');
    }

    public function pharmacyDispensations(): HasMany
    {
        return $this->hasMany(PharmacyDispensation::class, 'prescription_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => MedicalPrescriptionStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinida');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => MedicalPrescriptionType::tryFrom((string) $this->prescription_type)?->label() ?? 'Rotina');
    }

    public function canBeEdited(): Attribute
    {
        return Attribute::get(fn () => $this->status === MedicalPrescriptionStatus::Draft->value);
    }

    public function isFinalized(): Attribute
    {
        return Attribute::get(fn () => $this->status === MedicalPrescriptionStatus::Finalized->value && $this->finalized_at !== null);
    }

    public function hasClinicalAlert(): Attribute
    {
        return Attribute::get(fn () => (bool) $this->has_alert || $this->items->contains(fn ($item) => $item->has_clinical_alert));
    }
}
