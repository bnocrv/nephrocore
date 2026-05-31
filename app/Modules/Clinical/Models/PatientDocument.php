<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\PatientDocumentConfidentiality;
use App\Modules\Clinical\Enums\PatientDocumentStatus;
use App\Modules\Clinical\Enums\PatientDocumentType;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientDocument extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = [
        'uuid', 'unit_id', 'patient_id', 'category_id', 'current_version_id', 'title',
        'description', 'document_number', 'issuer', 'document_type', 'status',
        'confidentiality_level', 'issued_at', 'expires_at', 'approved_at', 'rejected_at',
        'approved_by', 'rejected_by', 'rejection_reason', 'active', 'metadata',
        'patient_visible', 'patient_visible_from', 'patient_visible_until',
        'created_by', 'updated_by',
        'type', 'uploaded_by', 'file_path',
    ];

    protected $appends = ['is_expired', 'download_url', 'current_file_name'];

    protected static function booted(): void
    {
        static::creating(function (self $document): void {
            $document->uuid ??= (string) Str::uuid();
            $document->status ??= PatientDocumentStatus::PendingReview->value;
            $document->confidentiality_level ??= PatientDocumentConfidentiality::Normal->value;
            $document->type ??= $document->document_type;
            $document->active = $document->active ?? true;
        });
    }

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'active' => 'boolean',
            'patient_visible' => 'boolean',
            'patient_visible_from' => 'datetime',
            'patient_visible_until' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true)->where('status', '!=', PatientDocumentStatus::Archived->value);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->whereDate('expires_at', '<', now());
    }

    public function scopePendingReview(Builder $query): Builder
    {
        return $query->where('status', PatientDocumentStatus::PendingReview->value);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', PatientDocumentStatus::Approved->value);
    }

    public function scopePatientVisible(Builder $query): Builder
    {
        return $query->where('patient_visible', true)
            ->where(fn (Builder $query) => $query->whereNull('patient_visible_from')->orWhere('patient_visible_from', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('patient_visible_until')->orWhere('patient_visible_until', '>=', now()));
    }

    public function scopeByCategory(Builder $query, mixed $categoryId): Builder
    {
        return $query->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId));
    }

    public function scopeByPatient(Builder $query, mixed $patientId): Builder
    {
        return $query->where('patient_id', $patientId);
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $query, int $unitId) => $query->where('unit_id', $unitId));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query, string $term) => $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('document_number', 'like', "%{$term}%")
                ->orWhere('issuer', 'like', "%{$term}%");
        }));
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PatientDocumentCategory::class, 'category_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(PatientDocumentVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PatientDocumentVersion::class)->latest('version_number');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isExpired(): Attribute
    {
        return Attribute::get(fn (): bool => $this->expires_at !== null && $this->expires_at->isPast());
    }

    public function downloadUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->exists && $this->patient_id
            ? route('clinical.patients.documents.download', [$this->patient_id, $this->id], false)
            : null);
    }

    public function currentFileName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->currentVersion?->original_name);
    }

    public function statusLabel(): string
    {
        return PatientDocumentStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido';
    }

    public function typeLabel(): string
    {
        return PatientDocumentType::tryFrom((string) $this->document_type)?->label() ?? 'Documento';
    }

    public function confidentialityLabel(): string
    {
        return PatientDocumentConfidentiality::tryFrom((string) $this->confidentiality_level)?->label() ?? 'Normal';
    }
}
