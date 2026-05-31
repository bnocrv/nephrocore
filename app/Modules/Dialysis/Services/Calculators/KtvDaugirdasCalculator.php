<?php

namespace App\Modules\Dialysis\Services\Calculators;

class KtvDaugirdasCalculator
{
    /**
     * Daugirdas JT. Second generation logarithmic estimates of single-pool variable volume Kt/V.
     * Formula: Kt/V = -ln(R - 0.008*t) + (4 - 3.5*R) * UF/W.
     */
    public function calculate(float $preBun, float $postBun, float $sessionHours, float $ufLiters, float $postWeightKg): ?float
    {
        if (! $this->isValid(compact('preBun', 'postBun', 'sessionHours', 'ufLiters', 'postWeightKg'))) {
            return null;
        }

        $r = $postBun / $preBun;
        $logTerm = $r - (0.008 * $sessionHours);

        if ($logTerm <= 0 || $r <= 0 || $r >= 1) {
            return null;
        }

        return round((-log($logTerm)) + ((4 - (3.5 * $r)) * ($ufLiters / $postWeightKg)), 3);
    }

    public function isValid(array $inputs): bool
    {
        foreach (['preBun', 'postBun', 'sessionHours', 'ufLiters', 'postWeightKg'] as $key) {
            if (! isset($inputs[$key]) || ! is_numeric($inputs[$key]) || (float) $inputs[$key] <= 0) {
                return false;
            }
        }

        return (float) $inputs['postBun'] < (float) $inputs['preBun'];
    }

    public function getMissingInputs(array $inputs): array
    {
        return collect(['preBun', 'postBun', 'sessionHours', 'ufLiters', 'postWeightKg'])
            ->filter(fn (string $key): bool => ! isset($inputs[$key]) || ! is_numeric($inputs[$key]) || (float) $inputs[$key] <= 0)
            ->values()
            ->all();
    }

    public function getFormulaDescription(): string
    {
        return 'Kt/V Daugirdas II: -ln(R - 0,008*t) + (4 - 3,5*R) * UF/W.';
    }

    public function getMinimumAdequacy(): float
    {
        return 1.2;
    }
}
