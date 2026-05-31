<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\Contracts\SchedulingRuleContract;

abstract class BaseSchedulingRule implements SchedulingRuleContract
{
    public function appliesTo(string $contextType): bool
    {
        return in_array($contextType, $this->contexts(), true);
    }

    protected function contexts(): array
    {
        return ['medical_appointment', 'hemodialysis_schedule', 'hemodialysis_session', 'professional_roster'];
    }
}
