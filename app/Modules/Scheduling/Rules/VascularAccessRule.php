<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;

class VascularAccessRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'VascularAccessRule';
    }

    protected function contexts(): array
    {
        return ['hemodialysis_schedule', 'hemodialysis_session'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        if ($this->availability->hasVascularAccess($context)) {
            return SchedulingRuleResult::pass();
        }

        return SchedulingRuleResult::warning([['conflict_type' => SchedulingConflictType::MissingVascularAccess->value, 'severity' => SchedulingSeverity::Warning->value, 'title' => 'Paciente sem acesso vascular ativo', 'description' => 'Agenda HD sem acesso vascular informado.']], [], ['Paciente sem acesso vascular.']);
    }
}
