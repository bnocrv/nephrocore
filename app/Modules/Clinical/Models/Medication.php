<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Medication extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'name', 'generic_name', 'commercial_name', 'active_ingredient', 'code', 'therapeutic_class', 'pharmaceutical_form', 'concentration', 'unit_of_measure', 'is_controlled', 'requires_prescription', 'high_alert', 'active', 'is_active', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['is_controlled' => 'boolean', 'requires_prescription' => 'boolean', 'high_alert' => 'boolean', 'active' => 'boolean', 'is_active' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where(fn ($q) => $q->where('active', true)->orWhere('is_active', true));
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
