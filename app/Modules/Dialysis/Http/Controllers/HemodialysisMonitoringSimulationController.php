<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Http\Requests\GenerateSimulatedMonitoringDataRequest;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\HemodialysisSimulatedDataService;
use Illuminate\Http\RedirectResponse;

class HemodialysisMonitoringSimulationController extends Controller
{
    public function __invoke(GenerateSimulatedMonitoringDataRequest $request, HemodialysisSession $session, HemodialysisSimulatedDataService $simulation, AuditLogger $audit): RedirectResponse
    {
        $measurement = $simulation->generate($session, $request->user(), $request, (bool) $request->boolean('critical'));
        $audit->success('hemodialysis_monitoring.simulation_generated', $measurement, ['session_id' => $session->id, 'patient_id' => $session->patient_id, 'unit_id' => $session->unit_id, 'source' => 'simulated'], $request);

        return back()->with('success', 'Dado simulado gerado.');
    }
}
