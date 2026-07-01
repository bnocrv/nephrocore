<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use Carbon\Carbon;

class WorkloadLimitRule extends BaseSchedulingRule
{
    public function code(): string
    {
        return 'WorkloadLimitRule';
    }

    protected function contexts(): array
    {
        return ['professional_roster'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $professionalId = $context['professional_id'] ?? null;
        if (! $professionalId) {
            return SchedulingRuleResult::pass();
        }
        $startsAt = Carbon::parse($context['starts_at']);
        $minutes = ProfessionalRosterShift::query()->active()->where('professional_id', $professionalId)->whereBetween('starts_at', [$startsAt->copy()->startOfWeek(), $startsAt->copy()->endOfWeek()])->get()->sum(fn ($shift) => $shift->starts_at && $shift->ends_at ? $shift->starts_at->diffInMinutes($shift->ends_at) : 0);
        $minutes += $startsAt->diffInMinutes(Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addHours(6)));
        if ($minutes <= (int) ($context['max_weekly_minutes'] ?? 2640)) {
            return SchedulingRuleResult::pass(['Carga horária dentro do limite.']);
        }

        return SchedulingRuleResult::warning([['conflict_type' => SchedulingConflictType::WorkloadExceeded->value, 'severity' => SchedulingSeverity::Warning->value, 'title' => 'Carga horária excedida', 'description' => 'Carga horária semanal projetada acima do limite configurado.']], [], ['Carga horária profissional excedida.'], ['projected_minutes' => $minutes]);
    }
}
