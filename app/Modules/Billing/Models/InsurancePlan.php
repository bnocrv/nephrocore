<?php

namespace App\Modules\Billing\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Billing\Enums\CoverageType;
use App\Modules\Billing\Enums\InsurancePlanCategory;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsurancePlan extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'insurance_provider_id', 'unit_id', 'code', 'name', 'category', 'coverage_type', 'accommodation_type', 'requires_authorization', 'requires_referral', 'emergency_coverage', 'dialysis_coverage', 'active', 'metadata', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $plan) => $plan->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['requires_authorization' => 'boolean', 'requires_referral' => 'boolean', 'emergency_coverage' => 'boolean', 'dialysis_coverage' => 'boolean', 'active' => 'boolean', 'metadata' => 'array'];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function patientInsurances(): HasMany
    {
        return $this->hasMany(PatientInsurance::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn ($query) => $query->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")));
    }

    public function categoryLabel(): string
    {
        return InsurancePlanCategory::tryFrom((string) $this->category)?->label() ?? $this->category;
    }

    public function coverageLabel(): string
    {
        return CoverageType::tryFrom((string) $this->coverage_type)?->label() ?? $this->coverage_type;
    }
}
