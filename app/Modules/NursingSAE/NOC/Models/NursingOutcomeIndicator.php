<?php

namespace App\Modules\NursingSAE\NOC\Models;

use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NursingOutcomeIndicator extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'nursing_outcome_id', 'code', 'title', 'description', 'scale_min', 'scale_max', 'active', 'metadata'];

    protected static function booted(): void
    {
        static::creating(fn (self $indicator): string => $indicator->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function outcome(): BelongsTo
    {
        return $this->belongsTo(NursingOutcome::class, 'nursing_outcome_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(PatientNursingOutcomeEvaluation::class);
    }

    public function containsScore(float|int $score): bool
    {
        return $score >= $this->scale_min && $score <= $this->scale_max;
    }
}
