<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;

class ScheduleBlockRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'ScheduleBlockRule';
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        if (! $this->availability->hasScheduleBlock($context)) {
            return SchedulingRuleResult::pass();
        }

        return SchedulingRuleResult::block([['conflict_type' => SchedulingConflictType::ScheduleBlock->value, 'severity' => SchedulingSeverity::Critical->value, 'title' => 'Bloqueio operacional', 'description' => 'Existe bloqueio operacional para unidade, sala, cadeira ou máquina.']], [], ['Bloqueio operacional ativo.'], [], SchedulingSeverity::Critical);
    }
}
