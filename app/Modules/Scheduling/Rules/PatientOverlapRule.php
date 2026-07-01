<?php

namespace App\Modules\Scheduling\Rules;

use App\Modules\Scheduling\DTOs\SchedulingRuleResult;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Services\SchedulingAvailabilityService;
use Carbon\Carbon;

class PatientOverlapRule extends BaseSchedulingRule
{
    public function __construct(private readonly SchedulingAvailabilityService $availability) {}

    public function code(): string
    {
        return 'PatientOverlapRule';
    }

    protected function contexts(): array
    {
        return ['medical_appointment', 'hemodialysis_schedule', 'hemodialysis_session'];
    }

    public function evaluate(array $context): SchedulingRuleResult
    {
        $startsAt = Carbon::parse($context['starts_at']);
        $endsAt = Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addMinutes(30));
        if (! $this->availability->patientOverlap($context['patient_id'] ?? null, (int) $context['unit_id'], $startsAt, $endsAt, $context['ignore_appointment_id'] ?? null, $context['ignore_occurrence_id'] ?? null)) {
            return SchedulingRuleResult::pass();
        }

        $conflict = [
            'conflict_type' => SchedulingConflictType::PatientOverlap->value,
            'severity' => SchedulingSeverity::Blocking->value,
            'title' => 'Sobreposição do paciente',
            'description' => 'O paciente já possui consulta, sessão ou escala no período.',
        ];

        if (($context['urgent_fit'] ?? false) && filled($context['justification'] ?? null)) {
            $conflict['severity'] = SchedulingSeverity::Warning->value;
            $conflict['description'] = 'Encaixe urgente com sobreposição do paciente justificada.';

            return SchedulingRuleResult::warning([$conflict], [], ['Encaixe urgente com sobreposição do paciente.']);
        }

        return SchedulingRuleResult::block([$conflict], [], ['Paciente já alocado no horário.']);
    }
}
