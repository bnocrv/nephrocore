<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;
use Carbon\Carbon;

class StationAvailabilityRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'StationAvailabilityRule';
    }

    protected function contexts(): array
    {
        return ['hemodialysis_schedule', 'hemodialysis_session', 'station'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $startsAt = Carbon::parse($context['starts_at']);
        $endsAt = Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addMinutes(240));
        if (! $this->availability->stationAvailable($context['station_id'] ?? null)) {
            return SchedulingRuleResult::block([['conflict_type' => SchedulingConflictType::StationUnavailable->value, 'severity' => SchedulingSeverity::Blocking->value, 'title' => 'Cadeira indisponível', 'description' => 'Cadeira HD não está ativa e disponível.']], [], ['Cadeira indisponível.']);
        }
        if ($this->availability->resourceOverlap('station', $context['station_id'] ?? null, (int) $context['unit_id'], $startsAt, $endsAt, $context['ignore_occurrence_id'] ?? null)) {
            return SchedulingRuleResult::block([['conflict_type' => SchedulingConflictType::StationOverlap->value, 'severity' => SchedulingSeverity::Blocking->value, 'title' => 'Sobreposição de cadeira', 'description' => 'Cadeira já alocada no período.']], [], ['Cadeira já alocada.']);
        }

        return SchedulingRuleResult::pass();
    }
}
