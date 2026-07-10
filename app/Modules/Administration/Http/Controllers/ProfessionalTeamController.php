<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Enums\ProfessionalTeamRole;
use App\Modules\Administration\Http\Requests\StoreProfessionalTeamMemberRequest;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalTeamMember;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\ProfessionalTeamService;
use Illuminate\View\View;

class ProfessionalTeamController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ProfessionalTeamMember::class);

        return view('pages.administration.professional-teams.index', ['members' => ProfessionalTeamMember::query()->forCurrentUnit()->with(['professional', 'unit'])->orderBy('team_name')->paginate(20), 'professionals' => HealthcareProfessional::query()->active()->orderBy('full_name')->get(), 'units' => Unit::query()->active()->orderBy('name')->get(), 'roles' => ProfessionalTeamRole::cases()]);
    }

    public function store(StoreProfessionalTeamMemberRequest $r, ProfessionalTeamService $s)
    {
        $this->authorize('create', ProfessionalTeamMember::class);
        $s->create($r->validated() + ['active' => $r->boolean('active', true)], $r->user());

        return back()->with('success', 'Equipe atualizada.');
    }

    public function update(StoreProfessionalTeamMemberRequest $r, ProfessionalTeamMember $teamMember, ProfessionalTeamService $s)
    {
        $this->authorize('update', $teamMember);
        $s->update($teamMember, $r->validated() + ['active' => $r->boolean('active')], $r->user());

        return back()->with('success', 'Membro atualizado.');
    }
}
