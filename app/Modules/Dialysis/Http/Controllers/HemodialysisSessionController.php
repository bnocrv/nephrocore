<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Http\Requests\CancelHemodialysisSessionRequest;
use App\Modules\Dialysis\Http\Requests\EndHemodialysisSessionRequest;
use App\Modules\Dialysis\Http\Requests\StartHemodialysisSessionRequest;
use App\Modules\Dialysis\Http\Requests\StoreHemodialysisSessionRequest;
use App\Modules\Dialysis\Http\Requests\UpdateHemodialysisSessionRequest;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\HemodialysisSessionEndService;
use App\Modules\Dialysis\Services\HemodialysisSessionSearchService;
use App\Modules\Dialysis\Services\HemodialysisSessionService;
use App\Modules\Dialysis\Services\HemodialysisSessionStartService;
use App\Modules\Dialysis\Services\HemodialysisSessionSummaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisSessionController extends Controller
{
    public function index(Request $request, HemodialysisSessionSearchService $search, HemodialysisSessionSummaryService $summary): View
    {
        $this->authorize('viewAny', HemodialysisSession::class);

        return view('pages.dialysis.sessions.index', ['sessions' => $search->sessions($request->all()), 'summary' => $summary->summary($request->string('date')->toString() ?: null), 'statuses' => HemodialysisSessionStatus::cases(), 'shifts' => HemodialysisSessionShift::cases(), 'rooms' => DialysisRoom::query()->forCurrentUnit()->orderBy('name')->get()]);
    }

    public function create(): View
    {
        $this->authorize('create', HemodialysisSession::class);

        return view('pages.dialysis.sessions.create', $this->form(new HemodialysisSession(['session_date' => today(), 'status' => HemodialysisSessionStatus::Scheduled->value, 'session_type' => HemodialysisSessionType::Routine->value])));
    }

    public function store(StoreHemodialysisSessionRequest $request, HemodialysisSessionService $service): RedirectResponse
    {
        $patient = Patient::query()->forCurrentUnit()->findOrFail($request->validated('patient_id'));
        $session = $service->create($patient, $request->validated(), $request->user(), $request);

        return redirect()->route('dialysis.sessions.show', $session)->with('success', 'Sessão HD criada.');
    }

    public function show(HemodialysisSession $session): View
    {
        $this->authorize('view', $session);

        return view('pages.dialysis.sessions.show', ['session' => $session->load(['patient', 'room', 'station', 'machine', 'measurements', 'incidents', 'sessionPrescription.dialysisPrescription', 'latestLiveSnapshot', 'openMonitoringAlerts']), 'currentPrescription' => $session->patient?->currentDialysisPrescription]);
    }

    public function edit(HemodialysisSession $session): View
    {
        $this->authorize('update', $session);

        return view('pages.dialysis.sessions.edit', $this->form($session));
    }

    public function update(UpdateHemodialysisSessionRequest $request, HemodialysisSession $session, HemodialysisSessionService $service): RedirectResponse
    {
        $service->update($session, $request->validated(), $request->user(), $request);

        return redirect()->route('dialysis.sessions.show', $session)->with('success', 'Sessão HD atualizada.');
    }

    public function start(StartHemodialysisSessionRequest $request, HemodialysisSession $session, HemodialysisSessionStartService $service): RedirectResponse
    {
        $service->start($session, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Sessão iniciada.');
    }

    public function end(EndHemodialysisSessionRequest $request, HemodialysisSession $session, HemodialysisSessionEndService $service): RedirectResponse
    {
        $service->end($session, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Sessão encerrada.');
    }

    public function cancel(CancelHemodialysisSessionRequest $request, HemodialysisSession $session, HemodialysisSessionService $service): RedirectResponse
    {
        $service->cancel($session, $request->validated('cancellation_reason'), $request->user(), $request);

        return back()->with('warning', 'Sessão cancelada.');
    }

    private function form(HemodialysisSession $session): array
    {
        return ['session' => $session, 'patients' => Patient::query()->forCurrentUnit()->active()->orderBy('full_name')->limit(200)->get(), 'rooms' => DialysisRoom::query()->forCurrentUnit()->active()->orderBy('name')->get(), 'stations' => DialysisStation::query()->with('room')->forCurrentUnit()->active()->orderBy('code')->get(), 'machines' => DialysisMachine::query()->with('station')->forCurrentUnit()->active()->orderBy('code')->get(), 'statuses' => HemodialysisSessionStatus::cases(), 'shifts' => HemodialysisSessionShift::cases(), 'types' => HemodialysisSessionType::cases()];
    }
}
