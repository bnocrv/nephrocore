<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UnitService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(array $data, Request $request): Unit
    {
        $unit = Unit::query()->create($data + [
            'uuid' => (string) Str::uuid(),
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        if ($unit->is_main) {
            Unit::query()->where('clinic_id', $unit->clinic_id)->where('id', '!=', $unit->id)->update(['is_main' => false]);
        }

        $this->auditLogger->success('multiunit.unit_created', $unit, ['organization_id' => $unit->organization_id, 'clinic_id' => $unit->clinic_id, 'unit_id' => $unit->id], $request);

        return $unit;
    }

    public function update(Unit $unit, array $data, Request $request): Unit
    {
        $old = $unit->only(array_keys($data));
        $unit->fill($data + ['updated_by' => $request->user()?->id])->save();

        if ($unit->is_main) {
            Unit::query()->where('clinic_id', $unit->clinic_id)->where('id', '!=', $unit->id)->update(['is_main' => false]);
        }

        $this->auditLogger->forModel($unit, 'multiunit.unit_updated', $old, $unit->fresh()->only(array_keys($old)), $request);

        return $unit;
    }

    public function setActive(Unit $unit, bool $active, Request $request): Unit
    {
        $unit = $this->update($unit, ['active' => $active], $request);
        $this->auditLogger->success($active ? 'multiunit.unit_activated' : 'multiunit.unit_deactivated', $unit, ['unit_id' => $unit->id], $request);

        return $unit;
    }

    public function assignUser(Unit $unit, User $user, Request $request, ?string $roleContext = null, bool $isDefault = false): void
    {
        if ($isDefault) {
            foreach ($user->units()->pluck('units.id') as $unitId) {
                $user->units()->updateExistingPivot($unitId, ['is_default' => false]);
            }
        }

        $user->units()->syncWithoutDetaching([
            $unit->id => [
                'role_context' => $roleContext,
                'is_default' => $isDefault,
                'active' => true,
                'assigned_by' => $request->user()?->id,
                'assigned_at' => now(),
            ],
        ]);

        $this->auditLogger->success('multiunit.user_assigned_to_unit', $unit, ['unit_id' => $unit->id, 'affected_user_id' => $user->id], $request);
    }

    public function detachUser(Unit $unit, User $user, Request $request): void
    {
        $user->units()->detach($unit->id);
        $this->auditLogger->success('multiunit.user_removed_from_unit', $unit, ['unit_id' => $unit->id, 'affected_user_id' => $user->id], $request);
    }
}
