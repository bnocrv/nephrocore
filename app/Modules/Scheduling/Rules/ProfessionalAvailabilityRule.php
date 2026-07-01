<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;

class ProfessionalAvailabilityRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'ProfessionalAvailabilityRule';
    }

    protected function contexts(): array
    {
        return ['medical_appointment', 'professional_roster'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $available = array_key_exists('professional_user_id', $context)
            ? $this->availability->professionalUserAvailable($context['professional_user_id'], (int) $context['unit_id'])
            : $this->availability->professionalAvailable($context['professional_id'] ?? null, (int) $context['unit_id']);

        if ($available) {
            return SchedulingRuleResult::pass();
        }

        return SchedulingRuleResult::block([[
            'conflict_type' => SchedulingConflictType::ProfessionalUnavailable->value,
            'severity' => SchedulingSeverity::Critical->value,
            'title' => 'Profissional indisponível',
            'description' => 'Profissional inativo, suspenso ou sem vínculo ativo com a unidade.',
        ]], [], ['Profissional indisponível.'], [], SchedulingSeverity::Critical);
    }
}
