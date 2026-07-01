<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Enums\ProfessionalCoverageType;
use App\Modules\Administration\Enums\ProfessionalRosterStatus;
use App\Modules\Administration\Enums\ProfessionalRosterType;
use App\Modules\Administration\Http\Requests\StoreProfessionalRosterRequest;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRoster;
use App\Modules\Administration\Models\ProfessionalShiftType;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\ProfessionalRosterSearchService;
use App\Modules\Administration\Services\ProfessionalRosterService;
use Illuminate\Http\Request;

class ProfessionalRosterController extends Controller
{
    public function index(Request $r, ProfessionalRosterSearchService $s)
    {
        $this->authorize('viewAny', ProfessionalRoster::class);

        return view('pages.administration.rosters.index', ['rosters' => $s->paginate($r->only(['search', 'status', 'roster_type'])), 'statuses' => ProfessionalRosterStatus::cases(), 'types' => ProfessionalRosterType::cases()]);
    }

    public function create()
    {
        $this->authorize('create', ProfessionalRoster::class);

        return view('pages.administration.rosters.create', $this->data(new ProfessionalRoster));
    }

    public function store(StoreProfessionalRosterRequest $r, ProfessionalRosterService $s)
    {
        $m = $s->create($r->validated(), $r->user());

        return redirect()->route('administration.rosters.show', $m);
    }

    public function show(ProfessionalRoster $roster)
    {
        $this->authorize('view', $roster);

        return view('pages.administration.rosters.show', $this->data($roster->load(['shifts.professional', 'shifts.sector', 'shifts.attendanceRecord'])));
    }

    public function edit(ProfessionalRoster $roster)
    {
        $this->authorize('update', $roster);

        return view('pages.administration.rosters.edit', $this->data($roster));
    }

    public function update(StoreProfessionalRosterRequest $r, ProfessionalRoster $roster, ProfessionalRosterService $s)
    {
        $this->authorize('update', $roster);
        $s->update($roster, $r->validated(), $r->user());

        return redirect()->route('administration.rosters.show', $roster);
    }

    public function submit(ProfessionalRoster $roster, ProfessionalRosterService $s)
    {
        $this->authorize('update', $roster);
        $s->submit($roster, request()->user());

        return back();
    }

    public function approve(ProfessionalRoster $roster, ProfessionalRosterService $s)
    {
        $this->authorize('approve', $roster);
        $s->approve($roster, request()->user());

        return back();
    }

    public function publish(ProfessionalRoster $roster, ProfessionalRosterService $s)
    {
        $this->authorize('publish', $roster);
        $s->publish($roster, request()->user());

        return back();
    }

    public function archive(ProfessionalRoster $roster, ProfessionalRosterService $s)
    {
        $this->authorize('update', $roster);
        $s->archive($roster, request()->user());

        return back();
    }

    private function data($roster): array
    {
        return compact('roster') + ['units' => Unit::query()->active()->get(), 'professionals' => HealthcareProfessional::query()->active()->orderBy('full_name')->get(), 'shiftTypes' => ProfessionalShiftType::query()->active()->get(), 'types' => ProfessionalRosterType::cases(), 'statuses' => ProfessionalRosterStatus::cases(), 'coverageTypes' => ProfessionalCoverageType::cases()];
    }
}
