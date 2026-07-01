<?php

namespace App\Modules\Sus\Services;

use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Sus\Enums\SusApacStatus;
use App\Modules\Sus\Enums\SusBillingStatus;
use App\Modules\Sus\Enums\SusCompetencyStatus;
use App\Modules\Sus\Enums\SusGlossStatus;
use App\Modules\Sus\Models\SusApac;
use App\Modules\Sus\Models\SusApacItem;
use App\Modules\Sus\Models\SusBilling;
use App\Modules\Sus\Models\SusCompetency;
use App\Modules\Sus\Models\SusGloss;

class SusDashboardService
{
    public function metrics(?int $unitId = null): array
    {
        $scope = fn ($q) => $q->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $linked = SusApacItem::query()->whereHas('apac', fn ($q) => $scope($q))->count();
        $sessions = $scope(HemodialysisSession::query())->where('status', 'completed')->whereMonth('session_date', now()->month)->whereYear('session_date', now()->year)->count();

        return ['open_competencies' => $scope(SusCompetency::query())->where('status', SusCompetencyStatus::Open->value)->count(), 'billed_sessions' => $linked, 'pending_sessions' => max(0, $sessions - $linked), 'expiring_apacs' => $scope(SusApac::query())->whereIn('status', [SusApacStatus::Active->value, SusApacStatus::PartiallyUsed->value])->whereBetween('end_date', [today(), today()->addDays(30)])->count(), 'open_glosses' => $scope(SusGloss::query())->whereIn('status', [SusGlossStatus::Open->value, SusGlossStatus::UnderReview->value])->count(), 'estimated_revenue' => (float) $scope(SusBilling::query())->whereNotIn('status', [SusBillingStatus::Cancelled->value, SusBillingStatus::Glossed->value])->sum('total_amount'), 'monthly_production' => SusApacItem::query()->whereHas('apac', fn ($q) => $scope($q))->whereMonth('performed_at', now()->month)->count()];
    }
}
