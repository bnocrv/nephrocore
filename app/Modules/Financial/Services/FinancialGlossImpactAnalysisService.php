<?php

namespace App\Modules\Financial\Services;

use App\Modules\InsuranceBilling\Models\InsuranceBillingGloss;
use App\Modules\Sus\Models\SusGloss;

class FinancialGlossImpactAnalysisService
{
    public function analyze(?int $unitId, int $month, int $year): array
    {
        $sus = SusGloss::query()->whereMonth('detected_at', $month)->whereYear('detected_at', $year)->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $insurance = InsuranceBillingGloss::query()->whereMonth('detected_at', $month)->whereYear('detected_at', $year)->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $glossed = (float) (clone $sus)->sum('amount') + (float) (clone $insurance)->sum('glossed_amount');
        $recovered = (float) (clone $insurance)->whereIn('status', ['reversed', 'resolved'])->sum('accepted_amount');
        $appealed = (float) (clone $insurance)->where('status', 'appealed')->sum('glossed_amount') + (float) (clone $sus)->where('status', 'contested')->sum('amount');
        $lost = (float) (clone $insurance)->where('status', 'accepted')->sum('glossed_amount') + (float) (clone $sus)->where('status', 'accepted')->sum('amount');

        return ['glossed' => $glossed, 'appealed' => $appealed, 'recovered' => $recovered, 'confirmed_loss' => $lost, 'recovery_rate' => $glossed ? round($recovered / $glossed * 100, 2) : 0];
    }
}
