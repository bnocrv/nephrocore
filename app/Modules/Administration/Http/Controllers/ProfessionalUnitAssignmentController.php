<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreProfessionalUnitAssignmentRequest;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;
use App\Modules\Administration\Services\ProfessionalUnitAssignmentService;

class ProfessionalUnitAssignmentController extends Controller
{
    public function store(StoreProfessionalUnitAssignmentRequest $r, HealthcareProfessional $professional, ProfessionalUnitAssignmentService $s)
    {
        $this->authorize('create', ProfessionalUnitAssignment::class);
        $s->create($professional, $this->payload($r), $r->user());

        return back()->with('success', 'Vínculo adicionado.');
    }

    public function update(StoreProfessionalUnitAssignmentRequest $r, HealthcareProfessional $professional, ProfessionalUnitAssignment $assignment, ProfessionalUnitAssignmentService $s)
    {
        abort_unless($assignment->professional_id === $professional->id, 404);
        $this->authorize('update', $assignment);
        $s->update($assignment, $this->payload($r), $r->user());

        return back()->with('success', 'Vínculo atualizado.');
    }

    private function payload($r): array
    {
        return $r->validated() + collect(['active', 'can_attend_patients', 'can_prescribe', 'can_sign_records', 'can_manage_hd_sessions'])->mapWithKeys(fn ($f) => [$f => $r->boolean($f)])->all();
    }
}
