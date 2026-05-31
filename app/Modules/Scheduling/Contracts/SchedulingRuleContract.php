<?php

namespace App\Modules\Scheduling\Contracts;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;

interface SchedulingRuleContract
{
    public function code(): string;

    public function appliesTo(string $contextType): bool;

    public function evaluate(array $context): SchedulingRuleResult;
}
