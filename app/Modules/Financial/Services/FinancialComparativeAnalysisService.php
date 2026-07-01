<?php

namespace App\Modules\Financial\Services;

use Carbon\CarbonImmutable;

class FinancialComparativeAnalysisService
{
    public function __construct(private readonly FinancialRevenueAnalysisService $revenue, private readonly FinancialIndicatorCalculationService $indicators) {}

    public function monthly(?int $unitId, int $month, int $year): array
    {
        $current = CarbonImmutable::create($year, $month, 1);
        $previous = $current->subMonth();
        $now = $this->revenue->analyze($unitId, $month, $year);
        $before = $this->revenue->analyze($unitId, $previous->month, $previous->year);

        return ['current' => $now, 'previous' => $before, 'variation_percent' => $this->indicators->variation((float) $now['total_sources'], (float) $before['total_sources']), 'reference' => $current->format('m/Y'), 'previous_reference' => $previous->format('m/Y')];
    }

    public function annual(?int $unitId, int $year): array
    {
        return collect(range(1, 12))->map(fn (int $month) => ['month' => $month] + $this->revenue->analyze($unitId, $month, $year))->all();
    }
}
