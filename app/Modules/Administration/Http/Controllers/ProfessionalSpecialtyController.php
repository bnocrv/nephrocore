<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreProfessionalSpecialtyRequest;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalSpecialty;
use App\Modules\Administration\Services\ProfessionalSpecialtyService;

class ProfessionalSpecialtyController extends Controller
{
    public function store(StoreProfessionalSpecialtyRequest $r, HealthcareProfessional $professional, ProfessionalSpecialtyService $s)
    {
        $this->authorize('create', ProfessionalSpecialty::class);
        $s->create($professional, $r->validated() + ['active' => $r->boolean('active', true), 'recognized' => $r->boolean('recognized')], $r->user());

        return back()->with('success', 'Especialidade adicionada.');
    }

    public function update(StoreProfessionalSpecialtyRequest $r, HealthcareProfessional $professional, ProfessionalSpecialty $specialty, ProfessionalSpecialtyService $s)
    {
        abort_unless($specialty->professional_id === $professional->id, 404);
        $this->authorize('update', $specialty);
        $s->update($specialty, $r->validated() + ['active' => $r->boolean('active'), 'recognized' => $r->boolean('recognized')], $r->user());

        return back()->with('success', 'Especialidade atualizada.');
    }
}
