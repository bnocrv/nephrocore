<?php

namespace App\Modules\Clinical\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ElectronicMedicalRecord extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'record_number', 'status', 'opened_at', 'closed_at', 'metadata', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $record) => $record->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime', 'metadata' => 'array'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MedicalRecordEntry::class, 'medical_record_id');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(MedicalRecordEpisode::class, 'medical_record_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open' && $this->closed_at === null;
    }
}
