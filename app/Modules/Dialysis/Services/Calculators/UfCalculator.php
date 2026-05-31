<?php

namespace App\Modules\Dialysis\Services\Calculators;

class UfCalculator
{
    /**
     * UF total from weight difference assumes 1 kg ~= 1 liter. KDOQI-oriented safety screen uses 13 ml/h/kg.
     */
    public function calculateUfTotal(float $preWeight, float $postWeight): ?float
    {
        if ($preWeight <= 0 || $postWeight <= 0 || $preWeight < $postWeight) {
            return null;
        }

        return round(($preWeight - $postWeight) * 1000, 2);
    }

    public function calculateUfRate(float $ufTotalMl, float $sessionMinutes): ?float
    {
        if ($ufTotalMl < 0 || $sessionMinutes <= 0) {
            return null;
        }

        return round($ufTotalMl / ($sessionMinutes / 60), 2);
    }

    public function calculateAchievementPercent(float $achieved, float $prescribed): ?float
    {
        if ($achieved < 0 || $prescribed <= 0) {
            return null;
        }

        return round(($achieved / $prescribed) * 100, 2);
    }

    public function isUfRateSafe(float $ufRateMlH, float $postWeightKg): bool
    {
        return $postWeightKg > 0 && ($ufRateMlH / $postWeightKg) <= 13.0;
    }

    public function getFormulaDescription(): string
    {
        return 'UF total = peso pré - peso pós; UF rate = UF total / horas; segurança <= 13 ml/h/kg.';
    }
}
