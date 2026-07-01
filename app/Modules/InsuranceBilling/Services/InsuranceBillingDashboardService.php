<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGloss;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGlossAppeal;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;

class InsuranceBillingDashboardService
{
    public function metrics(?int $unit = null): array
    {
        $q = fn ($m) => $m::query()->when($unit, fn ($q) => $q->where('unit_id', $unit));

        return ['open_batches' => $q(InsuranceBillingBatch::class)->whereNotIn('status', ['closed', 'cancelled'])->count(), 'ready_guides' => $q(InsuranceBillingGuide::class)->where('status', 'ready_to_bill')->count(), 'guides_with_errors' => $q(InsuranceBillingGuide::class)->whereNotNull('validation_errors')->count(), 'billed_amount' => (float) $q(InsuranceBillingBatch::class)->sum('total_amount'), 'glossed_amount' => (float) $q(InsuranceBillingGloss::class)->sum('glossed_amount'), 'open_glosses' => $q(InsuranceBillingGloss::class)->where('status', 'open')->count(), 'pending_appeals' => $q(InsuranceBillingGlossAppeal::class)->whereIn('status', ['draft', 'submitted'])->count()];
    }
}
