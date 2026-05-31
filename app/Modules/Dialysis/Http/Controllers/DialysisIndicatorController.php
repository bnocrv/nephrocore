<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\IndicatorCalculationTrigger;
use App\Modules\Dialysis\Jobs\CalculateSessionIndicatorsJob;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Policies\DialysisIndicatorPolicy;
use App\Modules\Dialysis\Services\DialysisIndicatorService;
use Illuminate\Http\Request;

class DialysisIndicatorController extends Controller
{
    public function __construct(private readonly DialysisIndicatorPolicy $policy, private readonly AuditLogger $audit) {}

    public function show(HemodialysisSession $session, DialysisIndicatorService $service)
    {
        abort_unless($this->policy->view(request()->user(), $session), 403);
        $session->load(['patient', 'machine', 'station', 'dialysisPrescription', 'indicator']);
        $indicator = $session->indicator ?? ($service->canCalculatePartial($session) ? $service->calculateForSession($session) : null);

        return view('pages.dialysis.indicators.show', compact('session', 'indicator'));
    }

    public function calculate(HemodialysisSession $session)
    {
        abort_unless($this->policy->recalculate(request()->user(), $session), 403);
        CalculateSessionIndicatorsJob::dispatchSync($session->id, IndicatorCalculationTrigger::ManualTrigger->value, ['calculated_by_user_id' => request()->user()->id]);
        $this->audit->info('dialysis_indicators.manual_recalculation_requested', $session, ['session_id' => $session->id]);

        return redirect()->route('dialysis.sessions.indicators.show', $session)->with('status', 'Indicadores recalculados.');
    }

    public function labData(HemodialysisSession $session)
    {
        abort_unless($this->policy->inputLabData(request()->user(), $session), 403);
        $session->load(['patient', 'indicator']);

        return view('pages.dialysis.indicators.lab-data', compact('session'));
    }

    public function storeLabData(HemodialysisSession $session, Request $request)
    {
        abort_unless($this->policy->inputLabData($request->user(), $session), 403);
        $data = $request->validate([
            'pre_bun_mg_dl' => ['nullable', 'numeric', 'min:0.01', 'max:500'],
            'post_bun_mg_dl' => ['nullable', 'numeric', 'min:0.01', 'max:500'],
            'pre_creatinine_mg_dl' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'post_creatinine_mg_dl' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pre_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'post_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'dry_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'calculation_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->audit->info('dialysis_indicators.lab_data_saved', $session, [
            'session_id' => $session->id,
            'fields' => array_keys(array_filter($data, fn ($value): bool => filled($value))),
        ]);

        CalculateSessionIndicatorsJob::dispatchSync($session->id, IndicatorCalculationTrigger::ManualTrigger->value, $data + [
            'calculated_by_user_id' => $request->user()->id,
            'data_source' => 'manual_lab_data',
        ]);

        return redirect()->route('dialysis.sessions.indicators.show', $session)->with('status', 'Dados laboratoriais salvos e indicadores recalculados.');
    }
}
