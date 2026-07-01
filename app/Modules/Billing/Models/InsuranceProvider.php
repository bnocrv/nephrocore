<?php

namespace App\Modules\Billing\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Billing\Enums\InsuranceProviderType;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceProvider extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'code', 'legal_name', 'trade_name', 'document', 'ans_code', 'type', 'email', 'phone', 'website', 'zipcode', 'street', 'number', 'complement', 'district', 'city', 'state', 'country', 'supports_authorization', 'supports_tiss', 'requires_guide', 'active', 'metadata', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $provider) => $provider->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['supports_authorization' => 'boolean', 'supports_tiss' => 'boolean', 'requires_guide' => 'boolean', 'active' => 'boolean', 'metadata' => 'array'];
    }

    public function plans(): HasMany
    {
        return $this->hasMany(InsurancePlan::class);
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
        return $query->when($term, fn (Builder $query) => $query->where(fn ($query) => $query->where('legal_name', 'like', "%{$term}%")->orWhere('trade_name', 'like', "%{$term}%")->orWhere('ans_code', 'like', "%{$term}%")->orWhere('document', 'like', "%{$term}%")));
    }

    public function typeLabel(): string
    {
        return InsuranceProviderType::tryFrom((string) $this->type)?->label() ?? $this->type;
    }
}
