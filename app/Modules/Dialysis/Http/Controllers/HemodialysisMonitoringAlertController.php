<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Http\Requests\AcknowledgeMonitoringAlertRequest;
use App\Modules\Dialysis\Http\Requests\DismissMonitoringAlertRequest;
use App\Modules\Dialysis\Http\Requests\ResolveMonitoringAlertRequest;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Services\HemodialysisAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HemodialysisMonitoringAlertController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', HemodialysisMonitoringAlert::class);
        $alerts = HemodialysisMonitoringAlert::query()->with(['patient', 'session', 'machine'])->forCurrentUnit()
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->level, fn ($q, $v) => $q->where('alert_level', $v))
            ->latest('triggered_at')->paginate(20)->withQueryString();

        return view('pages.dialysis.monitoring.alerts.index', ['alerts' => $alerts, 'levels' => MonitoringAlertLevel::cases(), 'statuses' => MonitoringAlertStatus::cases()]);
    }

    public function show(HemodialysisMonitoringAlert $alert): View
    {
        $this->authorize('view', $alert);

        return view('pages.dialysis.monitoring.alerts.show', ['alert' => $alert->load(['patient', 'session', 'machine', 'measurement'])]);
    }

    public function acknowledge(AcknowledgeMonitoringAlertRequest $request, HemodialysisMonitoringAlert $alert, HemodialysisAlertService $service): RedirectResponse
    {
        $service->acknowledge($alert, $request->user(), $request);

        return back()->with('success', 'Alerta reconhecido.');
    }

    public function resolve(ResolveMonitoringAlertRequest $request, HemodialysisMonitoringAlert $alert, HemodialysisAlertService $service): RedirectResponse
    {
        $service->resolve($alert, $request->validated('action_taken') ?? 'Resolvido', $request->user(), $request);

        return back()->with('success', 'Alerta resolvido.');
    }

    public function dismiss(DismissMonitoringAlertRequest $request, HemodialysisMonitoringAlert $alert, HemodialysisAlertService $service): RedirectResponse
    {
        $service->dismiss($alert, $request->user(), $request);

        return back()->with('warning', 'Alerta descartado.');
    }
}
