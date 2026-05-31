<?php

namespace App\Modules\ClinicalProtocols\Repositories;

use App\Modules\ClinicalProtocols\Models\ClinicalProtocol;
use Illuminate\Support\Collection;

class ClinicalProtocolRepository
{
    public function activeForUnit(?int $unitId = null): Collection
    {
        return ClinicalProtocol::query()
            ->with('activeRules')
            ->active()
            ->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', $unitId))
            ->get();
    }
}
