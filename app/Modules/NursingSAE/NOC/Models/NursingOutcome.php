<?php

namespace App\Modules\NursingSAE\NOC\Models;

use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NursingOutcome extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'code', 'title', 'domain', 'class', 'description', 'active', 'metadata'];

    protected static function booted(): void
    {
        static::creating(fn (self $outcome): string => $outcome->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(NursingOutcomeIndicator::class);
    }

    public function activeIndicators(): HasMany
    {
        return $this->indicators()->where('active', true);
    }

    public function patientOutcomes(): HasMany
    {
        return $this->hasMany(PatientNursingOutcome::class);
    }
}
