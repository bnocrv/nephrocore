<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Compliance\Services\AuditLogger;

class CoverageValidationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function validateEligibility(PatientInsurance $insurance): array
    {
        $valid = $insurance->active
            && $insurance->status === 'active'
            && ! $insurance->is_expired
            && $insurance->provider?->active
            && (! $insurance->plan || $insurance->plan->active);

        $result = [
            'eligible' => $valid,
            'dialysis_coverage' => (bool) ($insurance->plan?->dialysis_coverage ?? false),
            'requires_authorization' => (bool) ($insurance->plan?->requires_authorization ?? $insurance->provider?->supports_authorization),
            'reason' => $valid ? 'Cobertura elegível' : 'Cobertura inativa, expirada ou plano indisponível',
        ];

        $this->auditLogger->success('insurance.coverage_validated', $insurance, [
            'patient_id' => $insurance->patient_id,
            'provider_id' => $insurance->insurance_provider_id,
            'plan_id' => $insurance->insurance_plan_id,
            'unit_id' => $insurance->unit_id,
            'eligible' => $result['eligible'],
        ]);

        return $result;
    }
}
