<?php

namespace App\Modules\Billing\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Billing\Enums\PatientInsuranceStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientInsurance extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'patient_id', 'insurance_provider_id', 'insurance_plan_id', 'unit_id', 'membership_number', 'card_number', 'authorization_code', 'holder_name', 'holder_document', 'relationship_type', 'valid_from', 'valid_until', 'status', 'is_primary', 'active', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $insurance) => $insurance->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date', 'is_primary' => 'boolean', 'active' => 'boolean', 'metadata' => 'array'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true)->where('status', PatientInsuranceStatus::Active->value);
    }

    public function scopeExpiring(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('valid_until')->whereBetween('valid_until', [now(), now()->addDays($days)]);
    }

    public function statusLabel(): string
    {
        return PatientInsuranceStatus::tryFrom((string) $this->status)?->label() ?? $this->status;
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->valid_until?->isPast() ?? false;
    }
}
