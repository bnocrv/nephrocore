<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Enums\DialysisRiskLevel;
use App\Modules\Dialysis\Enums\DialysisTrendDirection;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\PatientDialysisTrend;
use Illuminate\Support\Collection;

class PatientDialysisTrendService
{
    public const PERIODS = ['last_3_sessions', 'last_6_sessions', 'last_month', 'last_3_months', 'last_6_months'];

    public function calculateTrend(Patient $patient, string $periodType): PatientDialysisTrend
    {
        $query = DialysisSessionIndicator::query()
            ->where('patient_id', $patient->id)
            ->where('unit_id', $patient->unit_id)
            ->whereNotNull('calculated_at')
            ->latest('calculated_at');

        [$periodStart, $periodEnd] = $this->periodBounds($periodType);
        if (str_starts_with($periodType, 'last_') && str_contains($periodType, 'month')) {
            $query->whereBetween('calculated_at', [$periodStart, $periodEnd]);
        }

        $indicators = str_contains($periodType, 'sessions')
            ? $query->limit((int) str($periodType)->after('last_')->before('_sessions')->toString())->get()->reverse()->values()
            : $query->get()->reverse()->values();

        $ktvValues = $indicators->pluck('ktv_daugirdas')->filter(fn ($v): bool => $v !== null)->map(fn ($v): float => (float) $v)->values();
        $urrValues = $indicators->pluck('urr_percent')->filter(fn ($v): bool => $v !== null)->map(fn ($v): float => (float) $v)->values();
        $scoreValues = $indicators->pluck('adequacy_score')->filter(fn ($v): bool => $v !== null)->map(fn ($v): float => (float) $v)->values();
        $ktvTrend = $this->direction($ktvValues);
        $risk = $this->riskLevel($indicators, $ktvTrend);
        $clinicalAlert = $risk->severity() >= DialysisRiskLevel::High->severity();

        return PatientDialysisTrend::query()->updateOrCreate(
            ['patient_id' => $patient->id, 'period_type' => $periodType],
            [
                'unit_id' => $patient->unit_id,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'sessions_count' => $indicators->count(),
                'sessions_adequate' => $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Adequate->value)->count(),
                'sessions_inadequate' => $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Inadequate->value)->count(),
                'sessions_borderline' => $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Borderline->value)->count(),
                'ktv_avg' => $ktvValues->isNotEmpty() ? round($ktvValues->avg(), 3) : null,
                'ktv_min' => $ktvValues->isNotEmpty() ? round($ktvValues->min(), 3) : null,
                'ktv_max' => $ktvValues->isNotEmpty() ? round($ktvValues->max(), 3) : null,
                'ktv_trend' => $ktvTrend->value,
                'urr_avg' => $urrValues->isNotEmpty() ? round($urrValues->avg(), 2) : null,
                'urr_trend' => $this->direction($urrValues)->value,
                'uf_achievement_avg' => $indicators->pluck('uf_achievement_percent')->filter()->isNotEmpty() ? round($indicators->pluck('uf_achievement_percent')->filter()->avg(), 2) : null,
                'adequacy_score_avg' => $scoreValues->isNotEmpty() ? round($scoreValues->avg(), 2) : null,
                'adequacy_trend' => $this->direction($scoreValues)->value,
                'risk_level' => $risk->value,
                'clinical_alert' => $clinicalAlert,
                'clinical_alert_reason' => $clinicalAlert ? 'Tendência desfavorável ou inadequação dialítica recorrente.' : null,
                'calculated_at' => now(),
            ]
        )->refresh();
    }

    public function calculateAllTrends(Patient $patient): array
    {
        return collect(self::PERIODS)->mapWithKeys(fn (string $period): array => [$period => $this->calculateTrend($patient, $period)])->all();
    }

    public function getTrendForPatient(string $patientId, string $periodType): ?PatientDialysisTrend
    {
        return PatientDialysisTrend::query()->where('patient_id', $patientId)->where('period_type', $periodType)->first();
    }

    public function detectClinicalAlert(PatientDialysisTrend $trend): bool
    {
        return (bool) $trend->clinical_alert;
    }

    private function direction(Collection $values): DialysisTrendDirection
    {
        if ($values->count() < 3) {
            return DialysisTrendDirection::InsufficientData;
        }

        $first = (float) $values->take(ceil($values->count() / 2))->avg();
        $last = (float) $values->skip(floor($values->count() / 2))->avg();
        $delta = $last - $first;

        return match (true) {
            $delta > 0.05 => DialysisTrendDirection::Improving,
            $delta < -0.05 => DialysisTrendDirection::Worsening,
            default => DialysisTrendDirection::Stable,
        };
    }

    private function riskLevel(Collection $indicators, DialysisTrendDirection $trend): DialysisRiskLevel
    {
        if ($indicators->count() < 3) {
            return DialysisRiskLevel::InsufficientData;
        }

        $inadequate = $indicators->where('overall_adequacy_status', DialysisAdequacyStatus::Inadequate->value)->count();
        $criticalKtv = $indicators->where('ktv_daugirdas', '<', 0.8)->count();

        return match (true) {
            $criticalKtv > 0 || ($trend === DialysisTrendDirection::Worsening && $inadequate >= 3) => DialysisRiskLevel::Critical,
            $trend === DialysisTrendDirection::Worsening || $inadequate >= 2 => DialysisRiskLevel::High,
            $inadequate === 1 => DialysisRiskLevel::Moderate,
            default => DialysisRiskLevel::Low,
        };
    }

    private function periodBounds(string $periodType): array
    {
        return match ($periodType) {
            'last_month' => [now()->subMonth()->toDateString(), today()->toDateString()],
            'last_3_months' => [now()->subMonths(3)->toDateString(), today()->toDateString()],
            'last_6_months' => [now()->subMonths(6)->toDateString(), today()->toDateString()],
            default => [now()->subMonths(6)->toDateString(), today()->toDateString()],
        };
    }
}
