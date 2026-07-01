<?php

namespace App\Modules\Administration\Models;

use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProfessionalSpecialty extends Model
{
    use Auditable,SoftDeletes;

    protected $fillable = ['uuid', 'professional_id', 'name', 'code', 'specialty_type', 'recognized', 'active', 'metadata'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['recognized' => 'boolean', 'active' => 'boolean', 'metadata' => 'array'];
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }
}
