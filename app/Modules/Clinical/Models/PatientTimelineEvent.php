<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\TimelineEventCategory;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventType;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientTimelineEvent extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'event_type', 'category', 'title',
        'description', 'summary', 'source_type', 'source_id', 'related_type',
        'related_id', 'source_label', 'icon', 'color', 'priority', 'event_group',
        'episode_id', 'medical_record_id', 'medical_record_entry_id',
        'severity', 'visibility', 'is_pinned', 'is_important',
        'patient_visible', 'patient_visible_from', 'patient_visible_until',
        'is_patient_visible', 'patient_friendly_summary', 'is_system_generated',
        'is_clinically_relevant', 'requires_attention', 'attention_reason',
        'reviewed_at', 'reviewed_by',
        'event_occurred_at', 'recorded_at', 'created_by', 'updated_by', 'metadata',
    ];

    protected $appends = [
        'formatted_occurred_at',
        'human_severity',
        'human_category',
        'display_source',
        'attention_label',
        'review_status',
        'visual_icon',
        'visual_color',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            $event->uuid ??= (string) Str::uuid();
            $event->event_occurred_at ??= now();
            $event->recorded_at ??= now();
            $event->visibility ??= TimelineEventVisibility::Normal->value;
            $event->severity ??= TimelineEventSeverity::Info->value;
        });
    }

    protected function casts(): array
    {
        return [
            'event_occurred_at' => 'datetime',
            'recorded_at' => 'datetime',
            'is_pinned' => 'boolean',
            'is_important' => 'boolean',
            'patient_visible' => 'boolean',
            'patient_visible_from' => 'datetime',
            'patient_visible_until' => 'datetime',
            'is_patient_visible' => 'boolean',
            'is_system_generated' => 'boolean',
            'is_clinically_relevant' => 'boolean',
            'requires_attention' => 'boolean',
            'reviewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function scopeChronological(Builder $query): Builder
    {
        return $query->orderBy('event_occurred_at')->orderBy('id');
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('priority')->orderByDesc('event_occurred_at')->orderByDesc('id');
    }

    public function scopeImportant(Builder $query): Builder
    {
        return $query->where('is_important', true);
    }

    public function scopePinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true);
    }

    public function scopeByCategory(Builder $query, ?string $category): Builder
    {
        return $query->when($category, fn (Builder $query) => $query->where('category', $category));
    }

    public function scopeByType(Builder $query, ?string $type): Builder
    {
        return $query->when($type, fn (Builder $query) => $query->where('event_type', $type));
    }

    public function scopeByVisibility(Builder $query, ?string $visibility): Builder
    {
        return $query->when($visibility, fn (Builder $query) => $query->where('visibility', $visibility));
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $query, int $unitId) => $query->where('unit_id', $unitId));
    }

    public function scopePatientVisible(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('patient_visible', true)->orWhere('is_patient_visible', true))
            ->where('visibility', '!=', TimelineEventVisibility::Confidential->value)
            ->where(fn (Builder $query) => $query->whereNull('patient_visible_from')->orWhere('patient_visible_from', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('patient_visible_until')->orWhere('patient_visible_until', '>=', now()));
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', TimelineEventSeverity::Critical->value);
    }

    public function scopeRequiresAttention(Builder $query): Builder
    {
        return $query->where('requires_attention', true);
    }

    public function scopeUnreviewed(Builder $query): Builder
    {
        return $query->whereNull('reviewed_at');
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->whereNotNull('reviewed_at');
    }

    public function scopeSystemGenerated(Builder $query): Builder
    {
        return $query->where('is_system_generated', true);
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->where('is_system_generated', false);
    }

    public function scopeClinicallyRelevant(Builder $query): Builder
    {
        return $query->where('is_clinically_relevant', true);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEpisode::class, 'episode_id');
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function medicalRecordEntry(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEntry::class, 'medical_record_entry_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function formattedOccurredAt(): Attribute
    {
        return Attribute::get(fn (): string => $this->event_occurred_at?->format('d/m/Y H:i') ?? '-');
    }

    public function humanSeverity(): Attribute
    {
        return Attribute::get(fn (): string => TimelineEventSeverity::tryFrom((string) $this->severity)?->label() ?? 'Informativo');
    }

    public function humanCategory(): Attribute
    {
        return Attribute::get(fn (): string => TimelineEventCategory::tryFrom((string) $this->category)?->label() ?? 'Clínico');
    }

    public function displaySource(): Attribute
    {
        return Attribute::get(fn (): string => $this->source_label ?: match (true) {
            str_contains((string) $this->source_type, 'MedicalSoapNote') => 'SOAP',
            str_contains((string) $this->source_type, 'MultidisciplinaryNote') => 'Equipe multidisciplinar',
            str_contains((string) $this->source_type, 'MedicalPrescription') => 'Prescrição',
            str_contains((string) $this->source_type, 'Exam') => 'Exames',
            str_contains((string) $this->source_type, 'PatientDocument') => 'Documentos',
            str_contains((string) $this->source_type, 'PatientDiagnosis') => 'Diagnósticos',
            str_contains((string) $this->source_type, 'VascularAccess') => 'Acesso vascular',
            default => $this->is_system_generated ? 'Sistema' : 'Manual',
        });
    }

    public function attentionLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->requires_attention ? ($this->attention_reason ?: 'Exige atenção') : 'Sem atenção pendente');
    }

    public function reviewStatus(): Attribute
    {
        return Attribute::get(fn (): string => $this->reviewed_at ? 'Revisado' : 'Não revisado');
    }

    public function visualIcon(): Attribute
    {
        return Attribute::get(fn (): string => $this->icon ?: match ((string) $this->event_type) {
            'alert', 'occurrence' => 'alert-triangle',
            'document' => 'files',
            'clinical_note' => 'file-heart',
            'exam_preparation', 'exam_result', 'exam_attachment' => 'database',
            'prescription_preparation' => 'clipboard-list',
            default => 'activity',
        });
    }

    public function visualColor(): Attribute
    {
        return Attribute::get(fn (): string => $this->color ?: match ((string) $this->severity) {
            TimelineEventSeverity::Critical->value => 'red',
            TimelineEventSeverity::Warning->value => 'amber',
            default => match ((string) $this->category) {
                'medical', 'clinical' => 'blue',
                'nursing' => 'emerald',
                'compliance' => 'slate',
                default => 'primary',
            },
        });
    }

    public function typeLabel(): string
    {
        return TimelineEventType::tryFrom((string) $this->event_type)?->label() ?? 'Evento';
    }

    public function visibilityLabel(): string
    {
        return TimelineEventVisibility::tryFrom((string) $this->visibility)?->label() ?? 'Normal';
    }
}
