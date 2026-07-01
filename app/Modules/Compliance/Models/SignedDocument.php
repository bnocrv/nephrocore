<?php

namespace App\Modules\Compliance\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Enums\SignedDocumentValidationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SignedDocument extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'digital_signature_request_id', 'original_name', 'signed_name', 'disk', 'path', 'mime_type', 'extension', 'size_bytes', 'checksum', 'manifest_path', 'manifest_checksum', 'validation_status', 'validated_at', 'validation_message', 'metadata', 'created_by'];

    protected $appends = ['display_validation_status', 'file_size_human'];

    protected function casts(): array
    {
        return ['validated_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $document) => $document->uuid ??= (string) Str::uuid());
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('validation_status', SignedDocumentValidationStatus::Valid->value);
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $q, int $unitId) => $q->where('unit_id', $unitId));
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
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

    public function signatureRequest(): BelongsTo
    {
        return $this->belongsTo(DigitalSignatureRequest::class, 'digital_signature_request_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function displayValidationStatus(): Attribute
    {
        return Attribute::get(fn () => SignedDocumentValidationStatus::tryFrom((string) $this->validation_status)?->label() ?? 'Não validado');
    }

    public function fileSizeHuman(): Attribute
    {
        return Attribute::get(fn () => $this->size_bytes >= 1048576 ? round($this->size_bytes / 1048576, 1).' MB' : round($this->size_bytes / 1024, 1).' KB');
    }
}
