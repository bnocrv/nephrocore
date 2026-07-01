<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;

class HemodialysisPrescriptionRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'HemodialysisPrescriptionRule';
    }

    protected function contexts(): array
    {
        return ['hemodialysis_schedule', 'hemodialysis_session'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        if ($this->availability->hasCurrentPrescription($context['patient_id'] ?? null)) {
            return SchedulingRuleResult::pass();
        }

        return SchedulingRuleResult::warning([['conflict_type' => SchedulingConflictType::MissingPrescription->value, 'severity' => SchedulingSeverity::Warning->value, 'title' => 'Paciente sem prescrição dialítica atual', 'description' => 'Agenda HD sem prescrição dialítica ativa e vigente.']], [], ['Paciente sem prescrição dialítica atual.']);
    }
}
