<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Http\Requests\StoreMonitoringMeasurementRequest;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use App\Modules\Dialysis\Services\HemodialysisMonitoringBoardService;
use App\Modules\Dialysis\Services\HemodialysisMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisMonitoringController extends Controller
{
    public function index(HemodialysisMonitoringBoardService $board): View
    {
        $this->authorize('viewAny', HemodialysisSession::class);
        return view('pages.dialysis.monitoring.index', ['summary' => $board->summary(), 'sessions' => $board->sessions()]);
    }

    public function show(Request $request, HemodialysisSession $session, AuditLogger $audit): View
    {
        $this->authorize('monitoring', $session);
        $audit->info('hemodialysis_monitoring.session_viewed', $session, ['session_id' => $session->id, 'patient_id' => $session->patient_id, 'unit_id' => $session->unit_id], $request);
        return view('pages.dialysis.monitoring.session', ['session' => $session->load(['patient','machine','station','sessionPrescription','latestLiveSnapshot','measurements' => fn ($q) => $q->latest('measured_at')->limit(20), 'openMonitoringAlerts'])]);
    }

    public function data(HemodialysisSession $session): JsonResponse
    {
        $this->authorize('monitoring', $session);
        return response()->json(['latest_snapshot' => $session->latestLiveSnapshot, 'measurements' => $session->measurements()->latest('measured_at')->limit(20)->get(), 'alerts' => $session->monitoringAlerts()->open()->latest('triggered_at')->get(), 'status' => $session->latestLiveSnapshot?->status, 'prescription_deviations' => $session->measurements()->where('prescription_deviation', true)->latest('measured_at')->limit(10)->get()]);
    }

    public function store(StoreMonitoringMeasurementRequest $request, HemodialysisSession $session, HemodialysisMonitoringService $monitoring): RedirectResponse
    {
        $monitoring->recordMeasurement($session, $request->validated(), $request->user(), $request);
        return back()->with('success', 'Medição monitorada registrada.');
    }
}
