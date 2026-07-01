<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MultidisciplinaryNote extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'medical_record_id', 'episode_id', 'medical_record_entry_id', 'note_number', 'discipline', 'title', 'status', 'confidentiality_level',
        'subjective_summary', 'objective_findings', 'assessment', 'plan', 'professional_notes', 'structured_data', 'is_important', 'requires_follow_up', 'follow_up_at', 'follow_up_reason',
        'finalized_at', 'finalized_by', 'correction_of_id', 'corrected_at', 'corrected_by', 'correction_reason', 'metadata', 'created_by', 'updated_by',
    ];

    protected $appends = ['display_discipline', 'display_status', 'display_confidentiality', 'summary', 'can_be_edited', 'is_finalized'];

    protected static function booted(): void
    {
        static::creating(fn (self $note) => $note->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'structured_data' => 'array',
            'is_important' => 'boolean',
            'requires_follow_up' => 'boolean',
            'follow_up_at' => 'datetime',
            'finalized_at' => 'datetime',
            'corrected_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', MultidisciplinaryNoteStatus::Draft->value);
    }

    public function scopeFinalized(Builder $query): Builder
    {
        return $query->where('status', MultidisciplinaryNoteStatus::Finalized->value);
    }

    public function scopeByDiscipline(Builder $query, string $discipline): Builder
    {
        return $query->where('discipline', $discipline);
    }

    public function scopeImportant(Builder $query): Builder
    {
        return $query->where('is_important', true);
    }

    public function scopeRequiringFollowUp(Builder $query): Builder
    {
        return $query->where('requires_follow_up', true);
    }

    public function scopeConfidential(Builder $query): Builder
    {
        return $query->where('confidentiality_level', MultidisciplinaryNoteConfidentiality::Confidential->value);
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('finalized_at')->orderByDesc('created_at')->orderByDesc('id');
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

    public function correctionOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'correction_of_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'correction_of_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayDiscipline(): Attribute
    {
        return Attribute::get(fn () => MultidisciplinaryDiscipline::tryFrom((string) $this->discipline)?->label() ?? 'Outra especialidade');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => MultidisciplinaryNoteStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinida');
    }

    public function displayConfidentiality(): Attribute
    {
        return Attribute::get(fn () => MultidisciplinaryNoteConfidentiality::tryFrom((string) $this->confidentiality_level)?->label() ?? 'Normal');
    }

    public function summary(): Attribute
    {
        return Attribute::get(fn () => collect([$this->assessment, $this->plan, $this->professional_notes, $this->subjective_summary])->filter()->map(fn ($value) => str($value)->limit(160)->toString())->implode(' · '));
    }

    public function canBeEdited(): Attribute
    {
        return Attribute::get(fn () => $this->status === MultidisciplinaryNoteStatus::Draft->value);
    }

    public function isFinalized(): Attribute
    {
        return Attribute::get(fn () => $this->status === MultidisciplinaryNoteStatus::Finalized->value && $this->finalized_at !== null);
    }
}
