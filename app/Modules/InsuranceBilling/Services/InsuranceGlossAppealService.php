<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossAppealStatus;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGloss;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGlossAppeal;

class InsuranceGlossAppealService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(InsuranceBillingGloss $g, string $reason, User $actor): InsuranceBillingGlossAppeal
    {
        $a = $g->appeals()->create(['unit_id' => $g->unit_id, 'appeal_number' => 'REC-'.now()->format('YmdHis'), 'status' => InsuranceGlossAppealStatus::Draft->value, 'appeal_reason' => $reason, 'requested_amount' => $g->glossed_amount, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $g->update(['status' => InsuranceGlossStatus::Appealed->value]);
        $this->audit->info('insurance_billing.appeal_created', $a, ['gloss_id' => $g->id, 'unit_id' => $g->unit_id]);

        return $a;
    }
}
