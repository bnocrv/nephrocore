<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Administration\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

trait OperationalPanelQuerySupport
{
    private function tableReady(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    private function currentUnitId(?User $user = null): ?int
    {
        $sessionUnit = session('current_unit_id');
        if ($sessionUnit) {
            return (int) $sessionUnit;
        }

        $defaultUnit = $user?->defaultUnit();
        if ($defaultUnit) {
            return (int) $defaultUnit->id;
        }

        return Unit::query()->orderBy('id')->value('id');
    }

    private function unitName(?int $unitId): string
    {
        return $unitId ? (Unit::query()->find($unitId)?->name ?? 'Unidade operacional') : 'Todas as unidades';
    }

    private function forUnit(Builder $query, ?int $unitId): Builder
    {
        return $unitId ? $query->where('unit_id', $unitId) : $query;
    }

    private function setting(string $key, mixed $default = null): mixed
    {
        if (! $this->tableReady('system_settings')) {
            return $default;
        }

        $value = SystemSetting::query()
            ->where('group', 'operations')
            ->where('key', $key)
            ->value('value');

        return $value ?? $default;
    }
}
