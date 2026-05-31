<?php

namespace App\Modules\ClinicalProtocols\Services;

use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolTaskStatus;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocol;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClinicalProtocolEngineService
{
    public function __construct(
        private readonly ClinicalRuleEvaluatorService $evaluator,
        private readonly ClinicalRecommendationService $recommendations,
        private readonly AuditLogger $audit,
    ) {}

    public function evaluatePatient(Patient $patient): Collection
    {
        $context = $this->patientContext($patient);

        return $this->activeProtocols($patient->unit_id)->map(fn (ClinicalProtocol $protocol) => $this->runProtocol($protocol, $patient, null, $context))->filter();
    }

    public function evaluateSession(HemodialysisSession $session): Collection
    {
        $session->loadMissing(['patient', 'indicator', 'measurements', 'incidents', 'monitoringAlerts']);
        $context = $this->patientContext($session->patient) + $this->sessionContext($session);

        return $this->activeProtocols($session->unit_id)->map(fn (ClinicalProtocol $protocol) => $this->runProtocol($protocol, $session->patient, $session, $context))->filter();
    }

    public function evaluateIndicators(DialysisSessionIndicator $indicator): Collection
    {
        $indicator->loadMissing(['patient', 'session']);
        $context = $this->patientContext($indicator->patient) + $this->indicatorContext($indicator);

        return $this->activeProtocols($indicator->unit_id)->map(fn (ClinicalProtocol $protocol) => $this->runProtocol($protocol, $indicator->patient, $indicator->session, $context))->filter();
    }

    public function runProtocol(ClinicalProtocol $protocol, Patient $patient, ?HemodialysisSession $session = null, ?array $context = null): ?ClinicalProtocolExecution
    {
        $protocol->loadMissing('activeRules');
        $context ??= $this->patientContext($patient) + ($session ? $this->sessionContext($session) : []);

        $this->audit->info('clinical_protocols.protocol_evaluated', $protocol, [
            'patient_id' => $patient->id,
            'session_id' => $session?->id,
        ]);

        $matched = [];
        foreach ($protocol->activeRules as $rule) {
            $metric = $rule->metric ?: $rule->rule_type;
            $parameters = $rule->parameters_json ?? [];
            $actual = data_get($context, $metric);

            if (in_array($rule->operator, ['trend_up', 'trend_down'], true)) {
                $parameters['values'] = data_get($context, $parameters['series'] ?? $metric, []);
            }

            if (! $this->evaluator->evaluate($actual, $rule->operator, $rule->threshold, $parameters)) {
                return null;
            }

            $matched[] = [
                'rule_id' => $rule->id,
                'rule_type' => $rule->rule_type,
                'metric' => $metric,
                'operator' => $rule->operator,
                'threshold' => $rule->threshold,
                'actual' => $actual,
                'parameters' => $parameters,
            ];
        }

        if ($matched === []) {
            return null;
        }

        return DB::transaction(function () use ($protocol, $patient, $session, $context, $matched): ClinicalProtocolExecution {
            $recommendation = $this->recommendations->make($protocol, $patient, $session, $matched, $context);

            $execution = ClinicalProtocolExecution::query()->create([
                'unit_id' => $session?->unit_id ?? $patient->unit_id,
                'protocol_id' => $protocol->id,
                'patient_id' => $patient->id,
                'session_id' => $session?->id,
                'triggered_at' => now(),
                'status' => $protocol->requires_approval ? ClinicalProtocolExecutionStatus::PendingApproval->value : ClinicalProtocolExecutionStatus::Evaluated->value,
                'execution_result' => ['matched_rules' => $matched, 'requires_approval' => $protocol->requires_approval],
                'recommendation' => $recommendation['summary']."\n\n".$recommendation['detail'],
                'evidence' => $recommendation,
                'justification' => $recommendation['justification'],
            ]);

            $execution->tasks()->create([
                'unit_id' => $execution->unit_id,
                'task_type' => $recommendation['task_type'],
                'title' => $recommendation['task_title'],
                'description' => $recommendation['task_description'],
                'due_date' => now()->addDays($protocol->priority === 'critical' ? 1 : 3)->toDateString(),
                'status' => ClinicalProtocolTaskStatus::Open->value,
            ]);

            $this->audit->warning('clinical_protocols.protocol_triggered', $execution, [
                'protocol_id' => $protocol->id,
                'patient_id' => $patient->id,
                'session_id' => $session?->id,
                'matched_rules' => $matched,
            ]);
            $this->audit->info('clinical_protocols.recommendation_created', $execution, [
                'recommendation' => $recommendation['summary'],
                'requires_approval' => true,
            ]);

            return $execution->load(['protocol', 'patient', 'tasks']);
        });
    }

    private function activeProtocols(?int $unitId): Collection
    {
        return ClinicalProtocol::query()
            ->with('activeRules')
            ->active()
            ->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', $unitId))
            ->get();
    }

    private function patientContext(Patient $patient): array
    {
        $latestExams = ExamRequestItem::query()
            ->where('patient_id', $patient->id)
            ->whereNotNull('result_value')
            ->latest('resulted_at')
            ->get()
            ->groupBy(fn (ExamRequestItem $item): string => str($item->exam_code ?: $item->exam_name)->lower()->ascii()->replace([' ', '-', '/'], '_')->toString())
            ->map(fn (Collection $items) => $items->first()?->result_value)
            ->all();

        $recentIndicators = DialysisSessionIndicator::query()->where('patient_id', $patient->id)->latest('calculated_at')->limit(6)->get();
        $recentSessions = HemodialysisSession::query()->where('patient_id', $patient->id)->latest('session_date')->limit(6)->get();
        $hypotensionEpisodes = HemodialysisSession::query()
            ->where('patient_id', $patient->id)
            ->where(fn ($query) => $query->where('pre_systolic_bp', '<', 90)->orWhere('post_systolic_bp', '<', 90))
            ->where('session_date', '>=', now()->subDays(30)->toDateString())
            ->count();

        return [
            'hb' => $latestExams['hb'] ?? $latestExams['hemoglobina'] ?? null,
            'hemoglobin' => $latestExams['hemoglobina'] ?? $latestExams['hb'] ?? null,
            'potassium' => $latestExams['potassio'] ?? $latestExams['k'] ?? null,
            'phosphorus' => $latestExams['fosforo'] ?? $latestExams['p'] ?? null,
            'missing_recent_exams_days' => optional(ExamRequestItem::query()->where('patient_id', $patient->id)->latest('resulted_at')->first()?->resulted_at)->diffInDays(now()) ?? 999,
            'ktv' => $recentIndicators->first()?->ktv_daugirdas,
            'urr' => $recentIndicators->first()?->urr_percent,
            'ktv_series' => $recentIndicators->pluck('ktv_daugirdas')->reverse()->values()->all(),
            'urr_series' => $recentIndicators->pluck('urr_percent')->reverse()->values()->all(),
            'hypotension_episodes_30d' => $hypotensionEpisodes,
            'recent_sessions_count' => $recentSessions->count(),
        ];
    }

    private function sessionContext(HemodialysisSession $session): array
    {
        $indicator = $session->indicator;

        return [
            'session' => [
                'pre_systolic_bp' => $session->pre_systolic_bp,
                'post_systolic_bp' => $session->post_systolic_bp,
                'has_incident' => $session->has_incident,
                'has_critical_event' => $session->has_critical_event,
                'incidents_count' => HemodialysisSessionIncident::query()->where('hemodialysis_session_id', $session->id)->count(),
                'alerts_count' => HemodialysisMonitoringAlert::query()->where('hemodialysis_session_id', $session->id)->count(),
            ],
            'session.pre_systolic_bp' => $session->pre_systolic_bp,
            'session.post_systolic_bp' => $session->post_systolic_bp,
            'session.has_incident' => $session->has_incident,
            'session.has_critical_event' => $session->has_critical_event,
            'session.incidents_count' => HemodialysisSessionIncident::query()->where('hemodialysis_session_id', $session->id)->count(),
            'session.alerts_count' => HemodialysisMonitoringAlert::query()->where('hemodialysis_session_id', $session->id)->count(),
        ] + ($indicator ? $this->indicatorContext($indicator) : []);
    }

    private function indicatorContext(DialysisSessionIndicator $indicator): array
    {
        return [
            'ktv' => $indicator->ktv_daugirdas,
            'urr' => $indicator->urr_percent,
            'uf_rate' => $indicator->uf_rate_ml_h,
            'adequacy_score' => $indicator->adequacy_score,
            'overall_adequacy_status' => $indicator->overall_adequacy_status,
        ];
    }
}
