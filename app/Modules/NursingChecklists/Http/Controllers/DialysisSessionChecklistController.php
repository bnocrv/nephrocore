<?php

namespace App\Modules\NursingChecklists\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use App\Modules\NursingChecklists\Services\NursingChecklistAutomationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisSessionChecklistController extends Controller
{
    public function index(HemodialysisSession $session, NursingChecklistAutomationService $automation): View
    {
        return view('pages.dialysis.sessions.checklists.index', [
            'session' => $session->load(['patient', 'machine', 'station']),
            'templates' => $automation->templatesForSession($session),
            'status' => $automation->sessionStatus($session),
        ]);
    }

    public function start(Request $request, HemodialysisSession $session, NursingChecklistAutomationService $automation): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('nursing_checklists.run'), 403);
        $data = $request->validate(['template_id' => ['required', 'integer', 'exists:nursing_checklist_templates,id']]);
        $template = NursingChecklistTemplate::query()->findOrFail($data['template_id']);
        $run = $automation->startForSession($session, $template, $request->user());

        return redirect()->route('clinical.nursing.checklists.runs.show', $run)->with('success', 'Checklist da sessão iniciado.');
    }
}
