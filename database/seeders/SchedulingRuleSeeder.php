<?php

namespace Database\Seeders;

use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingRuleType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Models\SchedulingRule;
use Illuminate\Database\Seeder;

class SchedulingRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['ProfessionalAvailabilityRule', 'Disponibilidade profissional', SchedulingRuleType::Availability, SchedulingContextType::MedicalAppointment, SchedulingSeverity::Critical, true, 10],
            ['ProfessionalOverlapRule', 'Sobreposição profissional', SchedulingRuleType::Conflict, SchedulingContextType::MedicalAppointment, SchedulingSeverity::Blocking, true, 20],
            ['PatientOverlapRule', 'Sobreposição de paciente', SchedulingRuleType::Conflict, SchedulingContextType::MedicalAppointment, SchedulingSeverity::Blocking, true, 30],
            ['StationAvailabilityRule', 'Disponibilidade de cadeira HD', SchedulingRuleType::DialysisResource, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Blocking, true, 40],
            ['MachineAvailabilityRule', 'Disponibilidade de máquina HD', SchedulingRuleType::DialysisResource, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Blocking, true, 50],
            ['ScheduleBlockRule', 'Bloqueios operacionais', SchedulingRuleType::OperationalBlock, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Critical, true, 60],
            ['HemodialysisPrescriptionRule', 'Prescrição dialítica atual', SchedulingRuleType::PatientSafety, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Warning, false, 70],
            ['VascularAccessRule', 'Acesso vascular ativo', SchedulingRuleType::PatientSafety, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Warning, false, 80],
            ['WorkloadLimitRule', 'Limite de carga horária', SchedulingRuleType::ProfessionalWorkload, SchedulingContextType::ProfessionalRoster, SchedulingSeverity::Warning, false, 90],
            ['RecurrenceConflictRule', 'Conflitos de recorrência', SchedulingRuleType::Recurrence, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Blocking, true, 100],
            ['ProfessionalAvailabilityRule', 'Disponibilidade em plantão', SchedulingRuleType::Availability, SchedulingContextType::ProfessionalRoster, SchedulingSeverity::Critical, true, 110],
            ['ProfessionalOverlapRule', 'Sobreposição em plantão', SchedulingRuleType::Conflict, SchedulingContextType::ProfessionalRoster, SchedulingSeverity::Blocking, true, 120],
            ['PatientOverlapRule', 'Sobreposição de paciente HD', SchedulingRuleType::Conflict, SchedulingContextType::HemodialysisSchedule, SchedulingSeverity::Blocking, true, 130],
        ];

        foreach ($rules as [$code, $name, $type, $context, $severity, $blocks, $order]) {
            SchedulingRule::query()->updateOrCreate(
                ['unit_id' => null, 'code' => $code, 'context_type' => $context->value],
                [
                    'name' => $name,
                    'description' => 'Regra inicial do motor inteligente de agendamentos.',
                    'rule_type' => $type->value,
                    'severity' => $severity->value,
                    'active' => true,
                    'blocks_scheduling' => $blocks,
                    'configuration' => [],
                    'sort_order' => $order,
                ]
            );
        }
    }
}
