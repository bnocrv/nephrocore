<?php

namespace App\Modules\Administration\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'legal_name', 'trade_name', 'document', 'document_type', 'email', 'phone', 'website', 'active', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array', 'deleted_at' => 'datetime'];
    }

    public function clinics(): HasMany
    {
        return $this->hasMany(Clinic::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('active', false);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $query) => $query->where(fn ($query) => $query
            ->where('legal_name', 'like', "%{$term}%")
            ->orWhere('trade_name', 'like', "%{$term}%")
            ->orWhere('document', 'like', "%{$term}%")));
    }
}
