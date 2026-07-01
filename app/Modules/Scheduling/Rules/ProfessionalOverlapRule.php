<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;
use Carbon\Carbon;

class ProfessionalOverlapRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'ProfessionalOverlapRule';
    }

    protected function contexts(): array
    {
        return ['medical_appointment', 'professional_roster'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $startsAt = Carbon::parse($context['starts_at']);
        $endsAt = Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addMinutes(30));
        $overlaps = array_key_exists('professional_user_id', $context)
            ? $this->availability->professionalUserOverlap($context['professional_user_id'], (int) $context['unit_id'], $startsAt, $endsAt, $context['ignore_appointment_id'] ?? null, $context['ignore_shift_id'] ?? null)
            : $this->availability->professionalOverlap($context['professional_id'] ?? null, (int) $context['unit_id'], $startsAt, $endsAt, $context['ignore_appointment_id'] ?? null, $context['ignore_shift_id'] ?? null);

        if (! $overlaps) {
            return SchedulingRuleResult::pass();
        }

        $conflict = [
            'conflict_type' => SchedulingConflictType::ProfessionalOverlap->value,
            'severity' => SchedulingSeverity::Blocking->value,
            'title' => 'Sobreposição do profissional',
            'description' => 'O profissional já possui consulta ou plantão no intervalo informado.',
        ];

        if (($context['urgent_fit'] ?? false) && filled($context['justification'] ?? null)) {
            $conflict['severity'] = SchedulingSeverity::Warning->value;
            $conflict['description'] = 'Encaixe urgente com sobreposição profissional justificada.';

            return SchedulingRuleResult::warning([$conflict], [], ['Encaixe urgente com sobreposição profissional.']);
        }

        return SchedulingRuleResult::block([$conflict], [], ['Profissional já alocado no horário.']);
    }
}
