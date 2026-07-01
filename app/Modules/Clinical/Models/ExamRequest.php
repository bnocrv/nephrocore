<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ExamRequest extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'episode_id', 'soap_note_id', 'diagnosis_id', 'request_number', 'status', 'priority', 'clinical_indication', 'justification', 'notes', 'requested_at', 'collection_expected_at', 'collected_at', 'resulted_at', 'cancelled_at', 'requested_by', 'cancelled_by', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_priority', 'result_summary', 'is_critical'];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime', 'collection_expected_at' => 'datetime', 'collected_at' => 'datetime', 'resulted_at' => 'datetime', 'cancelled_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $request) => $request->uuid ??= (string) Str::uuid());
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', [ExamRequestStatus::Draft->value, ExamRequestStatus::Requested->value, ExamRequestStatus::Collected->value, ExamRequestStatus::PartiallyResulted->value]);
    }

    public function scopeResulted(Builder $query): Builder
    {
        return $query->whereIn('status', [ExamRequestStatus::PartiallyResulted->value, ExamRequestStatus::Resulted->value, ExamRequestStatus::Reviewed->value]);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->whereHas('items', fn (Builder $q) => $q->where('is_critical', true));
    }

    public function scopeAbnormal(Builder $query): Builder
    {
        return $query->whereHas('items', fn (Builder $q) => $q->where('is_abnormal', true));
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->where('status', ExamRequestStatus::Reviewed->value);
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $q, int $unitId) => $q->where('unit_id', $unitId));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('requested_at')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEpisode::class, 'episode_id');
    }

    public function soapNote(): BelongsTo
    {
        return $this->belongsTo(MedicalSoapNote::class, 'soap_note_id');
    }

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(PatientDiagnosis::class, 'diagnosis_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExamRequestItem::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ExamResultAttachment::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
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

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => ExamRequestStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido');
    }

    public function displayPriority(): Attribute
    {
        return Attribute::get(fn () => ExamRequestPriority::tryFrom((string) $this->priority)?->label() ?? 'Rotina');
    }

    public function resultSummary(): Attribute
    {
        return Attribute::get(fn () => $this->items_count !== null ? "{$this->items_count} itens" : $this->items()->count().' itens');
    }

    public function isCritical(): Attribute
    {
        return Attribute::get(fn () => $this->relationLoaded('items') ? $this->items->contains('is_critical', true) : $this->items()->where('is_critical', true)->exists());
    }
}
