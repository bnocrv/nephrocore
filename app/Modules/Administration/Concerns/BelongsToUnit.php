<?php

namespace App\Modules\Administration\Concerns;

use App\Modules\Administration\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToUnit
{
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function scopeForCurrentUnit(Builder $query): Builder
    {
        return $query->when(session('current_unit_id'), fn (Builder $query, int $unitId) => $query->where('unit_id', $unitId));
    }

    public function scopeForCurrentUnitOrGlobal(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->when(session('current_unit_id'), fn (Builder $query, int $unitId) => $query->where('unit_id', $unitId))
                ->orWhereNull('unit_id');
        });
    }

    public function scopeForUnit(Builder $query, int|Unit $unit): Builder
    {
        return $query->where('unit_id', $unit instanceof Unit ? $unit->id : $unit);
    }
}
