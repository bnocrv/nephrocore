<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DialysisSector extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'name', 'code', 'description', 'sector_type', 'active', 'sort_order', 'metadata', 'created_by', 'updated_by'];

    protected $appends = ['display_type'];

    protected static function booted(): void
    {
        static::creating(fn (self $sector) => $sector->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(DialysisRoom::class, 'sector_id');
    }

    public function stations(): HasMany
    {
        return $this->hasMany(DialysisStation::class, 'sector_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeBySector(Builder $query, int $sectorId): Builder
    {
        return $query->whereKey($sectorId);
    }

    public function scopeOperational(Builder $query): Builder
    {
        return $query->active();
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => DialysisSectorType::tryFrom((string) $this->sector_type)?->label() ?? 'Outro');
    }
}
