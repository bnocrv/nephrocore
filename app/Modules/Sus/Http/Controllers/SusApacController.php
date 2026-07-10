<?php

namespace App\Modules\Sus\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Sus\Http\Requests\StoreSusApacItemRequest;
use App\Modules\Sus\Http\Requests\StoreSusApacRequest;
use App\Modules\Sus\Http\Requests\UpdateSusApacRequest;
use App\Modules\Sus\Models\SusApac;
use App\Modules\Sus\Models\SusCompetency;
use App\Modules\Sus\Services\SusApacService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusApacController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_apacs.view'), 403);

        return view('pages.sus.apacs.index', ['apacs' => SusApac::query()->forCurrentUnit()->with('patient')->latest()->paginate()]);
    }

    public function create(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_apacs.create'), 403);

        return view('pages.sus.apacs.create', ['patients' => Patient::query()->forCurrentUnit()->orderBy('full_name')->get(), 'competencies' => SusCompetency::query()->forCurrentUnit()->where('status', 'open')->get()]);
    }

    public function store(StoreSusApacRequest $r, SusApacService $service): RedirectResponse
    {
        $data = $r->validated();
        $apac = $service->create(Patient::query()->forCurrentUnit()->findOrFail($data['patient_id']), $data, $r->user(), $r);

        return redirect()->route('sus.apacs.show', $apac);
    }

    public function show(Request $r, SusApac $apac): View
    {
        abort_unless($r->user()->can('view', $apac), 403);

        return view('pages.sus.apacs.show', ['apac' => $apac->load(['patient', 'competency', 'items.session'])]);
    }

    public function edit(Request $r, SusApac $apac): View
    {
        abort_unless($r->user()->can('update', $apac), 403);

        return view('pages.sus.apacs.edit', ['apac' => $apac]);
    }

    public function update(UpdateSusApacRequest $r, SusApac $apac, SusApacService $service): RedirectResponse
    {
        abort_unless($r->user()->can('update', $apac), 403);
        $service->update($apac, $r->validated(), $r->user(), $r);

        return redirect()->route('sus.apacs.show', $apac);
    }

    public function storeItem(StoreSusApacItemRequest $r, SusApac $apac, SusApacService $service): RedirectResponse
    {
        abort_unless($r->user()->can('update', $apac), 403);
        $service->linkSession($apac, HemodialysisSession::query()->forCurrentUnit()->findOrFail($r->integer('hemodialysis_session_id')), $r->float('amount') ?: null, $r);

        return back()->with('status', 'Sessão vinculada à APAC.');
    }
}
