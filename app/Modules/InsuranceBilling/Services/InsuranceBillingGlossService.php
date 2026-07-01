<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossSeverity;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossStatus;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossType;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGloss;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;

class InsuranceBillingGlossService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(InsuranceBillingGuide $g, float $amount, string $reason, User $actor, InsuranceGlossType $type = InsuranceGlossType::Other): InsuranceBillingGloss
    {
        $x = $g->glosses()->create(['unit_id' => $g->unit_id, 'batch_id' => $g->batch_id, 'patient_id' => $g->patient_id, 'gloss_type' => $type->value, 'severity' => InsuranceGlossSeverity::Moderate->value, 'status' => InsuranceGlossStatus::Open->value, 'reason' => $reason, 'original_amount' => $g->total_amount, 'glossed_amount' => $amount, 'detected_at' => now(), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $g->update(['glossed_amount' => $g->glosses()->sum('glossed_amount')]);
        $this->audit->warning('insurance_billing.gloss_created', $x, ['guide_id' => $g->id, 'amount' => $amount, 'unit_id' => $g->unit_id]);

        return $x;
    }
}
