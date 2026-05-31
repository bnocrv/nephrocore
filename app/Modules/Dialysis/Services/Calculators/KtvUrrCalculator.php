<?php

namespace App\Modules\Dialysis\Services\Calculators;

class KtvUrrCalculator
{
    /**
     * URR: (1 - Cpos/Cpre) * 100. Simplified Kt/V estimate from Daugirdas/Depner relation.
     */
    public function calculateUrr(float $preBun, float $postBun): ?float
    {
        if ($preBun <= 0 || $postBun < 0 || $postBun >= $preBun) {
            return null;
        }

        return round((1 - ($postBun / $preBun)) * 100, 2);
    }

    public function estimateKtvFromUrr(float $urr): ?float
    {
        if ($urr <= 0 || $urr >= 100) {
            return null;
        }

        return round(max(0, (0.026 * $urr) - 1.46), 3);
    }

    public function isAdequateUrr(float $urr): bool
    {
        return $urr >= 65.0;
    }

    public function getFormulaDescription(): string
    {
        return 'URR = (1 - BUN pós/BUN pré) * 100; Kt/V estimado ~= 0,026 * URR - 1,46.';
    }
}
