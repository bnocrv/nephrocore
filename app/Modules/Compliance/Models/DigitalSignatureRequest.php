<?php

namespace App\Modules\Compliance\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Compliance\Enums\DigitalSignatureStatus;
use App\Modules\Compliance\Enums\DigitalSignatureType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DigitalSignatureRequest extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'signable_type', 'signable_id', 'request_number', 'signature_type', 'status', 'title', 'description', 'requested_by', 'signer_id', 'signer_name', 'signer_document', 'signer_email', 'signer_professional_license', 'requested_at', 'expires_at', 'signed_at', 'rejected_at', 'cancelled_at', 'document_hash', 'signature_hash', 'certificate_subject', 'certificate_issuer', 'certificate_serial', 'certificate_valid_from', 'certificate_valid_until', 'signature_provider', 'signature_algorithm', 'rejection_reason', 'cancellation_reason', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_type', 'is_signed', 'is_pending'];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime', 'expires_at' => 'datetime', 'signed_at' => 'datetime', 'rejected_at' => 'datetime', 'cancelled_at' => 'datetime', 'certificate_valid_from' => 'datetime', 'certificate_valid_until' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $signature) => $signature->uuid ??= (string) Str::uuid());
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', DigitalSignatureStatus::Pending->value);
    }

    public function scopeSigned(Builder $query): Builder
    {
        return $query->where('status', DigitalSignatureStatus::Signed->value);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', DigitalSignatureStatus::Rejected->value);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', DigitalSignatureStatus::Expired->value)->orWhere(fn ($q) => $q->where('status', DigitalSignatureStatus::Pending->value)->whereNotNull('expires_at')->where('expires_at', '<', now()));
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $q, int $unitId) => $q->where('unit_id', $unitId));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('requested_at')->orderByDesc('id');
    }

    public function signable(): MorphTo
    {
        return $this->morphTo();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signer_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function signedDocuments(): HasMany
    {
        return $this->hasMany(SignedDocument::class);
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn () => DigitalSignatureStatus::tryFrom((string) $this->status)?->label() ?? 'Indefinido');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn () => DigitalSignatureType::tryFrom((string) $this->signature_type)?->label() ?? 'Assinatura');
    }

    public function isSigned(): Attribute
    {
        return Attribute::get(fn () => $this->status === DigitalSignatureStatus::Signed->value && $this->signed_at !== null);
    }

    public function isPending(): Attribute
    {
        return Attribute::get(fn () => $this->status === DigitalSignatureStatus::Pending->value);
    }
}
