<?php

namespace App\Modules\Sus\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sus\Http\Requests\StoreSusCompetencyRequest;
use App\Modules\Sus\Models\SusCompetency;
use App\Modules\Sus\Services\SusCompetencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusCompetencyController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_competencies.view'), 403);

        return view('pages.sus.competencies.index', ['competencies' => SusCompetency::query()->forCurrentUnit()->latest('year')->latest('month')->paginate()]);
    }

    public function create(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_competencies.manage'), 403);

        return view('pages.sus.competencies.create');
    }

    public function store(StoreSusCompetencyRequest $r, SusCompetencyService $service): RedirectResponse
    {
        $c = $service->open($r->validated(), $r->user(), $r);

        return redirect()->route('sus.competencies.show', $c);
    }

    public function show(Request $r, SusCompetency $competency): View
    {
        abort_unless($r->user()->can('view', $competency), 403);

        return view('pages.sus.competencies.show', ['competency' => $competency->load(['apacs.patient', 'bpas', 'billings'])]);
    }

    public function close(Request $r, SusCompetency $competency, SusCompetencyService $service): RedirectResponse
    {
        abort_unless($r->user()->can('close', $competency), 403);
        $service->close($competency, $r->user(), $r);

        return back()->with('status', 'Competência fechada.');
    }
}
