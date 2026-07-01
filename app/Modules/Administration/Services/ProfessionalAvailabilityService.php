<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\HealthcareProfessional;
use Illuminate\Support\Collection;

class ProfessionalAvailabilityService
{
    public function availableForUnit(int $unitId, ?string $type = null): Collection
    {
        return HealthcareProfessional::query()->active()->when($type, fn ($q) => $q->where('professional_type', $type))->whereHas('unitAssignments', fn ($q) => $q->active()->where('unit_id', $unitId)->where('can_attend_patients', true))->with(['unitAssignments' => fn ($q) => $q->active()->where('unit_id', $unitId), 'specialties' => fn ($q) => $q->active()])->orderBy('full_name')->get();
    }

    public function isAvailable(HealthcareProfessional $p, int $unitId): bool
    {
        return $p->active && $p->activeAssignmentFor($unitId)?->can_attend_patients === true;
    }
}
