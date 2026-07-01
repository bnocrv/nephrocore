<?php

namespace App\Modules\Clinical\Models;

use App\Modules\Clinical\Enums\DiagnosticCodeSystem;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DiagnosticCodeReference extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'code_system', 'code', 'short_description', 'full_description', 'category', 'parent_code', 'active', 'metadata'];

    protected $appends = ['display_code', 'display_system'];

    protected static function booted(): void
    {
        static::creating(fn (self $reference) => $reference->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeByCodeSystem(Builder $query, string $system): Builder
    {
        return $query->where('code_system', $system);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn (Builder $query) => $query
            ->where('code', 'like', "%{$term}%")
            ->orWhere('short_description', 'like', "%{$term}%")
            ->orWhere('full_description', 'like', "%{$term}%")));
    }

    public function patientDiagnoses(): HasMany
    {
        return $this->hasMany(PatientDiagnosis::class, 'diagnostic_code_reference_id');
    }

    public function displayCode(): Attribute
    {
        return Attribute::get(fn (): string => strtoupper((string) $this->code_system).' '.$this->code);
    }

    public function displaySystem(): Attribute
    {
        return Attribute::get(fn (): string => DiagnosticCodeSystem::tryFrom((string) $this->code_system)?->label() ?? 'Código');
    }
}
