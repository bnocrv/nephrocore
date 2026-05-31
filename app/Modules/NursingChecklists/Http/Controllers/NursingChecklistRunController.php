<?php

namespace App\Modules\NursingChecklists\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Http\Requests\AnswerNursingChecklistItemRequest;
use App\Modules\NursingChecklists\Http\Requests\StartNursingChecklistRunRequest;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingChecklists\Models\NursingChecklistRunItem;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use App\Modules\NursingChecklists\Services\NursingChecklistRunService;
use App\Modules\NursingChecklists\Services\NursingChecklistSearchService;
use App\Modules\NursingChecklists\Services\NursingChecklistSummaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NursingChecklistRunController extends Controller
{
    public function index(Request $request, NursingChecklistSearchService $search, NursingChecklistSummaryService $summary): View
    {
        return view('pages.clinical.nursing.checklists.runs.index', [
            'runs' => $search->runs($request->all()),
            'summary' => $summary->overview(),
            'statuses' => NursingChecklistRunStatus::cases(),
            'templates' => NursingChecklistTemplate::query()->active()->when(session('current_unit_id'), fn ($query, int $unitId) => $query->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', $unitId)))->orderBy('name')->get(),
        ]);
    }

    public function show(NursingChecklistRun $run): View
    {
        return view('pages.clinical.nursing.checklists.runs.show', ['run' => $run->load(['template', 'runItems.templateItem', 'patient', 'hemodialysisSession', 'signedBy'])]);
    }

    public function store(StartNursingChecklistRunRequest $request, NursingChecklistRunService $service): RedirectResponse
    {
        $template = NursingChecklistTemplate::query()->findOrFail($request->validated('template_id'));
        $run = $service->start($template, $request->safe()->except('template_id') + ['unit_id' => $request->validated('unit_id') ?: session('current_unit_id')], $request->user());

        return redirect()->route('clinical.nursing.checklists.runs.show', $run)->with('success', 'Checklist iniciado.');
    }

    public function updateItem(AnswerNursingChecklistItemRequest $request, NursingChecklistRun $run, NursingChecklistRunItem $item, NursingChecklistRunService $service): RedirectResponse
    {
        $service->answerItem($run, $item, $request->validated(), $request->user());

        return back()->with('success', 'Item registrado.');
    }

    public function complete(Request $request, NursingChecklistRun $run, NursingChecklistRunService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('nursing_checklists.complete'), 403);
        $service->complete($run, $request->user());

        return back()->with('success', 'Checklist concluído.');
    }

    public function sign(Request $request, NursingChecklistRun $run, NursingChecklistRunService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('nursing_checklists.sign'), 403);
        $service->sign($run, $request->user());

        return back()->with('success', 'Checklist assinado.');
    }

    public function cancel(Request $request, NursingChecklistRun $run, NursingChecklistRunService $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('nursing_checklists.cancel'), 403);
        $data = $request->validate(['notes' => ['required', 'string', 'max:1000']]);
        $service->cancel($run, $data['notes'], $request->user());

        return back()->with('warning', 'Checklist cancelado.');
    }
}
