<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Enums\IndicatorCalculationTrigger;
use App\Modules\Dialysis\Enums\UfStatus;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Services\Calculators\AdequacyScoreCalculator;
use App\Modules\Dialysis\Services\Calculators\KtvDaugirdasCalculator;
use App\Modules\Dialysis\Services\Calculators\KtvUrrCalculator;
use App\Modules\Dialysis\Services\Calculators\SessionEfficiencyCalculator;
use App\Modules\Dialysis\Services\Calculators\UfCalculator;
use Illuminate\Support\Arr;

class DialysisIndicatorService
{
    public function __construct(
        private readonly KtvDaugirdasCalculator $daugirdas,
        private readonly KtvUrrCalculator $urr,
        private readonly UfCalculator $uf,
        private readonly SessionEfficiencyCalculator $efficiency,
        private readonly AdequacyScoreCalculator $score,
        private readonly AuditLogger $audit,
    ) {}

    public function calculateForSession(HemodialysisSession $session, array $additionalInputs = []): DialysisSessionIndicator
    {
        $session->loadMissing(['dialysisPrescription', 'indicator', 'latestLiveSnapshot', 'measurements']);
        $inputs = array_filter(array_merge($this->collectInputsFromSession($session), $additionalInputs), fn ($value): bool => $value !== null && $value !== '');
        $target = (float) ($inputs['ktv_target'] ?? $this->setting('dialysis_ktv_minimum_adequate', 1.2));
        $borderline = (float) $this->setting('dialysis_ktv_borderline_threshold', 1.0);
        $urrTarget = (float) $this->setting('dialysis_urr_minimum_adequate', 65.0);
        $formulaUsed = [];

        $effectiveMinutes = $inputs['effective_duration_minutes'] ?? $this->effectiveMinutes($session);
        $sessionHours = $effectiveMinutes ? $effectiveMinutes / 60 : null;
        $ufAchieved = $inputs['uf_achieved_ml'] ?? null;

        if ($ufAchieved === null && isset($inputs['pre_weight_kg'], $inputs['post_weight_kg'])) {
            $ufAchieved = $this->uf->calculateUfTotal((float) $inputs['pre_weight_kg'], (float) $inputs['post_weight_kg']);
        }

        $ktv = isset($inputs['pre_bun_mg_dl'], $inputs['post_bun_mg_dl'], $inputs['post_weight_kg']) && $sessionHours && $ufAchieved !== null
            ? $this->daugirdas->calculate((float) $inputs['pre_bun_mg_dl'], (float) $inputs['post_bun_mg_dl'], $sessionHours, $ufAchieved / 1000, (float) $inputs['post_weight_kg'])
            : null;
        if ($ktv !== null) {
            $formulaUsed['ktv_daugirdas'] = $this->daugirdas->getFormulaDescription();
        }

        $urrPercent = isset($inputs['pre_bun_mg_dl'], $inputs['post_bun_mg_dl'])
            ? $this->urr->calculateUrr((float) $inputs['pre_bun_mg_dl'], (float) $inputs['post_bun_mg_dl'])
            : null;
        $ktvUrr = $urrPercent !== null ? $this->urr->estimateKtvFromUrr($urrPercent) : null;
        if ($urrPercent !== null) {
            $formulaUsed['urr'] = $this->urr->getFormulaDescription();
        }

        $ufRate = ($ufAchieved !== null && $effectiveMinutes) ? $this->uf->calculateUfRate((float) $ufAchieved, (float) $effectiveMinutes) : null;
        $ufAchievement = isset($inputs['uf_prescribed_ml']) && $ufAchieved !== null ? $this->uf->calculateAchievementPercent((float) $ufAchieved, (float) $inputs['uf_prescribed_ml']) : null;
        $ufSafe = $ufRate !== null && isset($inputs['post_weight_kg']) ? $this->uf->isUfRateSafe($ufRate, (float) $inputs['post_weight_kg']) : true;
        if ($ufAchieved !== null || $ufRate !== null) {
            $formulaUsed['uf'] = $this->uf->getFormulaDescription();
        }

        $timeEfficiency = isset($inputs['prescribed_duration_minutes']) && $effectiveMinutes
            ? $this->efficiency->calculateTimeEfficiency((int) $effectiveMinutes, (int) $inputs['prescribed_duration_minutes'])
            : null;

        $bloodFlowDeviation = isset($inputs['blood_flow_prescribed_ml_min'], $inputs['blood_flow_achieved_avg_ml_min'])
            ? $this->efficiency->calculateBloodFlowDeviation((float) $inputs['blood_flow_prescribed_ml_min'], (float) $inputs['blood_flow_achieved_avg_ml_min'])
            : null;

        $dataCompleteness = $this->dataCompleteness($inputs + ['effective_duration_minutes' => $effectiveMinutes]);
        $result = $this->score->calculate([
            'ktv_daugirdas' => $ktv,
            'ktv_urr_estimated' => $ktvUrr,
            'urr_percent' => $urrPercent,
            'uf_achieved_ml' => $ufAchieved,
            'uf_prescribed_ml' => $inputs['uf_prescribed_ml'] ?? null,
            'uf_rate_ml_h' => $ufRate,
            'uf_rate_safe' => $ufSafe,
            'uf_achievement_percent' => $ufAchievement,
            'time_efficiency' => $timeEfficiency,
            'ktv_target' => $target,
            'ktv_borderline' => $borderline,
            'urr_target' => $urrTarget,
            'formula_used' => $formulaUsed,
            'data_completeness_percent' => $dataCompleteness,
        ]);

        $indicator = DialysisSessionIndicator::query()->updateOrCreate(
            ['session_id' => $session->id],
            [
                'unit_id' => $session->unit_id,
                'patient_id' => $session->patient_id,
                'prescription_id' => $session->dialysisPrescription?->id,
                'calculated_at' => now(),
                'calculated_by' => $additionalInputs['calculated_by'] ?? IndicatorCalculationTrigger::Automatic->value,
                'calculated_by_user_id' => $additionalInputs['calculated_by_user_id'] ?? auth()->id(),
                'data_source' => $additionalInputs['data_source'] ?? 'session',
                'ktv_daugirdas' => $ktv,
                'ktv_daugirdas_status' => $this->soluteStatus($ktv, $target, $borderline),
                'ktv_target' => $target,
                'ktv_urr_estimated' => $ktvUrr,
                'urr_percent' => $urrPercent,
                'urr_status' => $urrPercent === null ? DialysisAdequacyStatus::NotCalculated->value : ($urrPercent >= $urrTarget ? DialysisAdequacyStatus::Adequate->value : ($urrPercent >= 60 ? DialysisAdequacyStatus::Borderline->value : DialysisAdequacyStatus::Inadequate->value)),
                'uf_prescribed_ml' => $inputs['uf_prescribed_ml'] ?? null,
                'uf_achieved_ml' => $ufAchieved,
                'uf_rate_ml_h' => $ufRate,
                'uf_achievement_percent' => $ufAchievement,
                'uf_status' => $this->ufStatus($ufAchievement),
                'prescribed_duration_minutes' => $inputs['prescribed_duration_minutes'] ?? null,
                'effective_duration_minutes' => $effectiveMinutes,
                'time_efficiency_percent' => $timeEfficiency,
                'blood_flow_prescribed_ml_min' => $inputs['blood_flow_prescribed_ml_min'] ?? null,
                'blood_flow_achieved_avg_ml_min' => $inputs['blood_flow_achieved_avg_ml_min'] ?? null,
                'dialysate_flow_prescribed_ml_min' => $inputs['dialysate_flow_prescribed_ml_min'] ?? null,
                'dialysate_flow_achieved_avg_ml_min' => $inputs['dialysate_flow_achieved_avg_ml_min'] ?? null,
                'pre_bun_mg_dl' => $inputs['pre_bun_mg_dl'] ?? $session->indicator?->pre_bun_mg_dl,
                'post_bun_mg_dl' => $inputs['post_bun_mg_dl'] ?? $session->indicator?->post_bun_mg_dl,
                'pre_creatinine_mg_dl' => $inputs['pre_creatinine_mg_dl'] ?? $session->indicator?->pre_creatinine_mg_dl,
                'post_creatinine_mg_dl' => $inputs['post_creatinine_mg_dl'] ?? $session->indicator?->post_creatinine_mg_dl,
                'pre_weight_kg' => $inputs['pre_weight_kg'] ?? null,
                'post_weight_kg' => $inputs['post_weight_kg'] ?? null,
                'dry_weight_kg' => $inputs['dry_weight_kg'] ?? null,
                'overall_adequacy_status' => $result->overallStatus->value,
                'adequacy_score' => $result->adequacyScore,
                'deviations_count' => $result->deviationsCount,
                'warnings' => $result->warnings,
                'calculation_notes' => $additionalInputs['calculation_notes'] ?? null,
                'formula_used' => $result->formulaUsed,
                'data_completeness_percent' => $result->dataCompletenessPercent,
            ]
        );

        $this->audit->info('dialysis_indicators.calculated', $indicator, [
            'session_id' => $session->id,
            'patient_id' => $session->patient_id,
            'trigger' => $indicator->calculated_by,
            'status' => $indicator->overall_adequacy_status,
            'score' => $indicator->adequacy_score,
        ]);

        return $indicator->refresh();
    }

    public function recalculate(DialysisSessionIndicator $indicator, array $overrides = []): DialysisSessionIndicator
    {
        return $this->calculateForSession($indicator->session, $indicator->only([
            'pre_bun_mg_dl', 'post_bun_mg_dl', 'pre_creatinine_mg_dl', 'post_creatinine_mg_dl', 'pre_weight_kg', 'post_weight_kg', 'dry_weight_kg',
        ]) + $overrides + ['calculated_by' => IndicatorCalculationTrigger::ManualTrigger->value]);
    }

    public function getIndicatorForSession(string $sessionId): ?DialysisSessionIndicator
    {
        return DialysisSessionIndicator::query()->where('session_id', $sessionId)->first();
    }

    public function collectInputsFromSession(HemodialysisSession $session): array
    {
        $prescription = $session->dialysisPrescription;
        $indicator = $session->indicator;
        $snapshot = $session->latestLiveSnapshot;
        $measurements = $session->measurements;

        return [
            'pre_bun_mg_dl' => $indicator?->pre_bun_mg_dl,
            'post_bun_mg_dl' => $indicator?->post_bun_mg_dl,
            'pre_creatinine_mg_dl' => $indicator?->pre_creatinine_mg_dl,
            'post_creatinine_mg_dl' => $indicator?->post_creatinine_mg_dl,
            'pre_weight_kg' => $indicator?->pre_weight_kg ?? $session->pre_weight,
            'post_weight_kg' => $indicator?->post_weight_kg ?? $session->post_weight,
            'dry_weight_kg' => $indicator?->dry_weight_kg ?? $session->dry_weight ?? $prescription?->dry_weight,
            'uf_prescribed_ml' => $session->target_ultrafiltration ?? $prescription?->target_ultrafiltration,
            'uf_achieved_ml' => $snapshot?->ultrafiltration_volume ?? $session->achieved_ultrafiltration,
            'prescribed_duration_minutes' => $prescription?->session_duration_minutes ?? $session->scheduled_start_at?->diffInMinutes($session->scheduled_end_at),
            'effective_duration_minutes' => $this->effectiveMinutes($session),
            'blood_flow_prescribed_ml_min' => $prescription?->blood_flow_rate,
            'blood_flow_achieved_avg_ml_min' => $measurements->whereNotNull('blood_flow_rate')->avg('blood_flow_rate') ?: $snapshot?->blood_flow_rate,
            'dialysate_flow_prescribed_ml_min' => $prescription?->dialysate_flow_rate,
            'dialysate_flow_achieved_avg_ml_min' => $measurements->whereNotNull('dialysate_flow_rate')->avg('dialysate_flow_rate') ?: $snapshot?->dialysate_flow_rate,
        ];
    }

    public function getMissingInputs(HemodialysisSession $session): array
    {
        $inputs = $this->collectInputsFromSession($session);

        return collect(['pre_bun_mg_dl', 'post_bun_mg_dl', 'post_weight_kg', 'effective_duration_minutes'])
            ->filter(fn (string $key): bool => blank(Arr::get($inputs, $key)))
            ->values()
            ->all();
    }

    public function canCalculateFull(HemodialysisSession $session): bool
    {
        return $this->getMissingInputs($session) === [];
    }

    public function canCalculatePartial(HemodialysisSession $session): bool
    {
        return collect($this->collectInputsFromSession($session))->filter(fn ($value): bool => filled($value))->count() >= 3;
    }

    private function effectiveMinutes(HemodialysisSession $session): ?int
    {
        return $session->duration_in_minutes
            ?? ($session->started_at && $session->ended_at ? (int) $session->started_at->diffInMinutes($session->ended_at) : null)
            ?? $session->latestLiveSnapshot?->elapsed_minutes;
    }

    private function dataCompleteness(array $inputs): float
    {
        $required = ['pre_bun_mg_dl', 'post_bun_mg_dl', 'pre_weight_kg', 'post_weight_kg', 'uf_prescribed_ml', 'effective_duration_minutes', 'prescribed_duration_minutes', 'blood_flow_prescribed_ml_min', 'blood_flow_achieved_avg_ml_min'];
        $present = collect($required)->filter(fn (string $key): bool => filled($inputs[$key] ?? null))->count();

        return round(($present / count($required)) * 100, 2);
    }

    private function soluteStatus(?float $value, float $target, float $borderline): string
    {
        if ($value === null) {
            return DialysisAdequacyStatus::NotCalculated->value;
        }

        return $value >= $target ? DialysisAdequacyStatus::Adequate->value : ($value >= $borderline ? DialysisAdequacyStatus::Borderline->value : DialysisAdequacyStatus::Inadequate->value);
    }

    private function ufStatus(?float $achievement): string
    {
        if ($achievement === null) {
            return UfStatus::NotCalculated->value;
        }

        return match (true) {
            $achievement >= 95 && $achievement <= 105 => UfStatus::Achieved->value,
            $achievement >= 85 && $achievement < 95 => UfStatus::Borderline->value,
            $achievement > 105 => UfStatus::Exceeded->value,
            default => UfStatus::NotAchieved->value,
        };
    }

    private function setting(string $key, mixed $default): mixed
    {
        return SystemSetting::query()->where('key', $key)->value('value') ?? $default;
    }
}
