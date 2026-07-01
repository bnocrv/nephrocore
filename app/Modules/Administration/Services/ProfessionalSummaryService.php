<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\HealthcareProfessional;

class ProfessionalSummaryService
{
    public function for(HealthcareProfessional $p): array
    {
        $p->load(['user', 'specialties', 'unitAssignments.unit', 'teamMemberships.unit']);

        return ['professional' => $p, 'active_assignments' => $p->unitAssignments->where('active', true), 'active_specialties' => $p->specialties->where('active', true), 'teams' => $p->teamMemberships->where('active', true)];
    }
}
