<?php

namespace App\Modules\Dialysis\Services\Calculators;

class SessionEfficiencyCalculator
{
    public function calculateTimeEfficiency(int $effectiveMinutes, int $prescribedMinutes): ?float
    {
        if ($effectiveMinutes < 0 || $prescribedMinutes <= 0) {
            return null;
        }

        return round(min(120, ($effectiveMinutes / $prescribedMinutes) * 100), 2);
    }

    public function calculateBloodFlowDeviation(float $prescribed, float $achieved): ?float
    {
        if ($prescribed <= 0 || $achieved < 0) {
            return null;
        }

        return round((abs($prescribed - $achieved) / $prescribed) * 100, 2);
    }

    public function calculateCompositeScore(array $indicators): float
    {
        $time = (float) ($indicators['time_efficiency'] ?? 0);
        $uf = (float) ($indicators['uf_achievement_percent'] ?? 0);
        $flowDeviation = (float) ($indicators['blood_flow_deviation'] ?? 0);

        $score = (min($time, 100) * 0.4)
            + (max(0, 100 - abs(100 - $uf)) * 0.3)
            + (max(0, 100 - $flowDeviation) * 0.3);

        return round(max(0, min(100, $score)), 2);
    }

    public function getFormulaDescription(): string
    {
        return 'Eficiência = tempo efetivo/prescrito e desvios operacionais de UF e fluxo ponderados em score 0-100.';
    }
}
