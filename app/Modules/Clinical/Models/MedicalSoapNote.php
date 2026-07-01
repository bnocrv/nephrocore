<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicalSoapNote extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'medical_record_id', 'episode_id', 'medical_record_entry_id', 'note_number', 'title', 'status', 'confidentiality_level',
        'subjective', 'objective', 'assessment', 'plan', 'main_complaint', 'current_illness_history', 'physical_exam', 'diagnostic_hypotheses', 'clinical_impression', 'conduct', 'follow_up_plan',
        'is_important', 'requires_follow_up', 'follow_up_at', 'has_critical_alert', 'critical_alert_reason', 'finalized_at', 'finalized_by', 'signed_at', 'signed_by',
        'correction_of_id', 'corrected_at', 'corrected_by', 'correction_reason', 'metadata', 'created_by', 'updated_by',
    ];

    protected $appends = ['display_status', 'display_confidentiality', 'soap_summary', 'is_finalized', 'can_be_edited', 'has_complete_soap'];

    protected static function booted(): void
    {
        static::creating(fn (self $note) => $note->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['is_important' => 'boolean', 'requires_follow_up' => 'boolean', 'follow_up_at' => 'datetime', 'has_critical_alert' => 'boolean', 'finalized_at' => 'datetime', 'signed_at' => 'datetime', 'corrected_at' => 'datetime', 'metadata' => 'array'];
    }

    public function scopeDraft(Builder $q): Builder
    {
        return $q->where('status', SoapNoteStatus::Draft->value);
    }

    public function scopeFinalized(Builder $q): Builder
    {
        return $q->where('status', SoapNoteStatus::Finalized->value);
    }

    public function scopeImportant(Builder $q): Builder
    {
        return $q->where('is_important', true);
    }

    public function scopeRequiringFollowUp(Builder $q): Builder
    {
        return $q->where('requires_follow_up', true);
    }

    public function scopeConfidential(Builder $q): Builder
    {
        return $q->where('confidentiality_level', SoapNoteConfidentiality::Confidential->value);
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

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function correctionOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'correction_of_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'correction_of_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(PatientDiagnosis::class, 'soap_note_id');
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
        return Attribute::get(fn () => SoapNoteStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido');
    }

    public function displayConfidentiality(): Attribute
    {
        return Attribute::get(fn () => SoapNoteConfidentiality::tryFrom((string) $this->confidentiality_level)?->label() ?? 'Normal');
    }

    public function soapSummary(): Attribute
    {
        return Attribute::get(fn () => collect([$this->assessment, $this->plan, $this->main_complaint])->filter()->map(fn ($v) => str($v)->limit(160)->toString())->implode(' · '));
    }

    public function isFinalized(): Attribute
    {
        return Attribute::get(fn () => $this->status === SoapNoteStatus::Finalized->value && $this->finalized_at !== null);
    }

    public function canBeEdited(): Attribute
    {
        return Attribute::get(fn () => $this->status === SoapNoteStatus::Draft->value);
    }

    public function hasCompleteSoap(): Attribute
    {
        return Attribute::get(fn () => filled($this->subjective) && filled($this->objective) && filled($this->assessment) && filled($this->plan));
    }
}
