<?php

namespace App\Modules\Dialysis\Services\Calculators;

use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\ValueObjects\AdequacyScoreResult;

class AdequacyScoreCalculator
{
    public function calculate(array $calculatorResults): AdequacyScoreResult
    {
        $weights = $this->getWeights();
        $ktvTarget = (float) ($calculatorResults['ktv_target'] ?? 1.2);
        $borderline = (float) ($calculatorResults['ktv_borderline'] ?? 1.0);
        $urrTarget = (float) ($calculatorResults['urr_target'] ?? 65.0);
        $scoreParts = [];

        if (($calculatorResults['ktv_daugirdas'] ?? null) !== null) {
            $scoreParts['ktv'] = min(100, ((float) $calculatorResults['ktv_daugirdas'] / $ktvTarget) * 100) * $weights['ktv'];
        }

        if (($calculatorResults['urr_percent'] ?? null) !== null) {
            $scoreParts['urr'] = min(100, ((float) $calculatorResults['urr_percent'] / $urrTarget) * 100) * $weights['urr'];
        }

        if (($calculatorResults['uf_achievement_percent'] ?? null) !== null) {
            $scoreParts['uf'] = max(0, 100 - abs(100 - (float) $calculatorResults['uf_achievement_percent'])) * $weights['uf'];
        }

        if (($calculatorResults['time_efficiency'] ?? null) !== null) {
            $scoreParts['time'] = min(100, (float) $calculatorResults['time_efficiency']) * $weights['time'];
        }

        $availableWeight = collect(array_keys($scoreParts))->sum(fn (string $key): float => $weights[$key]);
        $score = $availableWeight > 0 ? round(array_sum($scoreParts) / $availableWeight, 2) : null;
        $warnings = $this->applyKdoqiRules($calculatorResults);
        $status = $this->status($calculatorResults, $score, $ktvTarget, $borderline);

        return new AdequacyScoreResult(
            ktvDaugirdas: $calculatorResults['ktv_daugirdas'] ?? null,
            ktvUrr: $calculatorResults['ktv_urr_estimated'] ?? null,
            urrPercent: $calculatorResults['urr_percent'] ?? null,
            ufAchieved: $calculatorResults['uf_achieved_ml'] ?? null,
            ufPrescribed: $calculatorResults['uf_prescribed_ml'] ?? null,
            ufRate: $calculatorResults['uf_rate_ml_h'] ?? null,
            timeEfficiency: $calculatorResults['time_efficiency'] ?? null,
            adequacyScore: $score,
            overallStatus: $status,
            warnings: $warnings,
            deviationsCount: count($warnings),
            formulaUsed: $calculatorResults['formula_used'] ?? [],
            dataCompletenessPercent: $calculatorResults['data_completeness_percent'] ?? null,
        );
    }

    public function applyKdoqiRules(array $results): array
    {
        $warnings = [];
        if (($results['ktv_daugirdas'] ?? null) !== null && (float) $results['ktv_daugirdas'] < (float) ($results['ktv_target'] ?? 1.2)) {
            $warnings[] = 'Kt/V abaixo da meta mínima configurada.';
        }
        if (($results['urr_percent'] ?? null) !== null && (float) $results['urr_percent'] < (float) ($results['urr_target'] ?? 65.0)) {
            $warnings[] = 'URR abaixo de 65%.';
        }
        if (($results['uf_rate_safe'] ?? true) === false) {
            $warnings[] = 'UF rate acima do limite de segurança ml/h/kg.';
        }
        if (($results['time_efficiency'] ?? null) !== null && (float) $results['time_efficiency'] < 90) {
            $warnings[] = 'Tempo efetivo inferior a 90% do prescrito.';
        }

        return $warnings;
    }

    public function getWeights(): array
    {
        return ['ktv' => 0.4, 'urr' => 0.2, 'uf' => 0.2, 'time' => 0.2];
    }

    private function status(array $results, ?float $score, float $ktvTarget, float $borderline): DialysisAdequacyStatus
    {
        if ($score === null) {
            return DialysisAdequacyStatus::NotCalculated;
        }

        $hasMainSolute = ($results['ktv_daugirdas'] ?? null) !== null || ($results['urr_percent'] ?? null) !== null;
        if (! $hasMainSolute) {
            return DialysisAdequacyStatus::Partial;
        }

        $ktv = $results['ktv_daugirdas'] ?? null;
        if ($ktv !== null) {
            if ((float) $ktv >= $ktvTarget && $score >= 80) {
                return DialysisAdequacyStatus::Adequate;
            }
            if ((float) $ktv >= $borderline && $score >= 60) {
                return DialysisAdequacyStatus::Borderline;
            }

            return DialysisAdequacyStatus::Inadequate;
        }

        if (($results['urr_percent'] ?? 0) >= ($results['urr_target'] ?? 65) && $score >= 75) {
            return DialysisAdequacyStatus::Adequate;
        }

        return $score >= 60 ? DialysisAdequacyStatus::Borderline : DialysisAdequacyStatus::Inadequate;
    }
}
