<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;

class RecurrenceConflictRule extends BaseSchedulingRule
{
    public function code(): string
    {
        return 'RecurrenceConflictRule';
    }

    protected function contexts(): array
    {
        return ['hemodialysis_schedule'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $collisions = (int) ($context['future_collisions'] ?? 0);
        if ($collisions === 0) {
            return SchedulingRuleResult::pass();
        }

        return SchedulingRuleResult::block([['conflict_type' => SchedulingConflictType::InvalidRecurrence->value, 'severity' => SchedulingSeverity::Blocking->value, 'title' => 'Recorrência com conflitos futuros', 'description' => 'A recorrência projetada gera colisões futuras.']], [], ['Recorrência inválida.'], ['future_collisions' => $collisions]);
    }
}
