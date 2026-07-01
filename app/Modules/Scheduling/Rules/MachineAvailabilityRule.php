<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;
use Carbon\Carbon;

class MachineAvailabilityRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'MachineAvailabilityRule';
    }

    protected function contexts(): array
    {
        return ['hemodialysis_schedule', 'hemodialysis_session', 'machine'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $startsAt = Carbon::parse($context['starts_at']);
        $endsAt = Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addMinutes(240));
        if (! $this->availability->machineAvailable($context['machine_id'] ?? null)) {
            return SchedulingRuleResult::block([['conflict_type' => SchedulingConflictType::MachineUnavailable->value, 'severity' => SchedulingSeverity::Blocking->value, 'title' => 'Máquina indisponível', 'description' => 'Máquina HD inativa, bloqueada, em manutenção ou indisponível.']], [], ['Máquina indisponível.']);
        }
        if ($this->availability->resourceOverlap('machine', $context['machine_id'] ?? null, (int) $context['unit_id'], $startsAt, $endsAt, $context['ignore_occurrence_id'] ?? null)) {
            return SchedulingRuleResult::block([['conflict_type' => SchedulingConflictType::MachineOverlap->value, 'severity' => SchedulingSeverity::Blocking->value, 'title' => 'Sobreposição de máquina', 'description' => 'Máquina já alocada no período.']], [], ['Máquina já alocada.']);
        }

        return SchedulingRuleResult::pass();
    }
}
