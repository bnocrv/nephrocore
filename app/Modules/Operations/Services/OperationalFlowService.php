<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Models\SchedulingConflict;

class OperationalFlowService
{
    use OperationalPanelQuerySupport;

    public function flow(User $user, ?int $unitId = null): array
    {
        $unitId ??= $this->currentUnitId($user);

        return [
            ['key' => 'waiting', 'label' => 'Aguardando', 'count' => $this->waiting($unitId), 'tone' => 'amber', 'description' => 'Consultas e HD ainda não iniciadas'],
            ['key' => 'in_appointment', 'label' => 'Em consulta', 'count' => $this->appointmentsInProgress($unitId), 'tone' => 'blue', 'description' => 'Atendimentos médicos em curso'],
            ['key' => 'in_hd', 'label' => 'Em HD', 'count' => $this->hdInProgress($unitId), 'tone' => 'emerald', 'description' => 'Sessões dialíticas em curso'],
            ['key' => 'completed', 'label' => 'Finalizados', 'count' => $this->completedToday($unitId), 'tone' => 'slate', 'description' => 'Encerrados hoje'],
            ['key' => 'pending_aftercare', 'label' => 'Pendências', 'count' => $this->pendingAftercare($unitId), 'tone' => 'red', 'description' => 'Checklist/conflitos abertos'],
            ['key' => 'delayed', 'label' => 'Atrasos e no-show', 'count' => $this->delayed($unitId), 'tone' => 'orange', 'description' => 'Atrasos operacionais do dia'],
        ];
    }

    private function waiting(?int $unitId): int
    {
        $hd = $this->tableReady('hemodialysis_sessions') ? $this->forUnit(HemodialysisSession::query(), $unitId)->whereDate('session_date', today())->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value])->count() : 0;
        $appointments = $this->tableReady('medical_appointments') ? $this->forUnit(MedicalAppointment::query(), $unitId)->whereDate('scheduled_at', today())->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value, MedicalAppointmentStatus::CheckedIn->value])->count() : 0;

        return $hd + $appointments;
    }

    private function appointmentsInProgress(?int $unitId): int
    {
        return $this->tableReady('medical_appointments') ? $this->forUnit(MedicalAppointment::query(), $unitId)->where('status', MedicalAppointmentStatus::InProgress->value)->count() : 0;
    }

    private function hdInProgress(?int $unitId): int
    {
        return $this->tableReady('hemodialysis_sessions') ? $this->forUnit(HemodialysisSession::query(), $unitId)->where('status', HemodialysisSessionStatus::InProgress->value)->count() : 0;
    }

    private function completedToday(?int $unitId): int
    {
        $hd = $this->tableReady('hemodialysis_sessions') ? $this->forUnit(HemodialysisSession::query(), $unitId)->whereDate('session_date', today())->where('status', HemodialysisSessionStatus::Completed->value)->count() : 0;
        $appointments = $this->tableReady('medical_appointments') ? $this->forUnit(MedicalAppointment::query(), $unitId)->whereDate('scheduled_at', today())->where('status', MedicalAppointmentStatus::Completed->value)->count() : 0;

        return $hd + $appointments;
    }

    private function pendingAftercare(?int $unitId): int
    {
        $checklists = $this->tableReady('nursing_checklist_runs') ? $this->forUnit(NursingChecklistRun::query(), $unitId)->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value, NursingChecklistRunStatus::Blocked->value])->count() : 0;
        $conflicts = $this->tableReady('scheduling_conflicts') ? $this->forUnit(SchedulingConflict::query(), $unitId)->where('status', SchedulingConflictStatus::Open->value)->count() : 0;

        return $checklists + $conflicts;
    }

    private function delayed(?int $unitId): int
    {
        $appointments = $this->tableReady('medical_appointments') ? $this->forUnit(MedicalAppointment::query(), $unitId)->whereDate('scheduled_at', today())->where(fn ($query) => $query->where('scheduled_at', '<', now())->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value])->orWhere('status', MedicalAppointmentStatus::NoShow->value))->count() : 0;
        $hd = $this->tableReady('hemodialysis_sessions') ? $this->forUnit(HemodialysisSession::query(), $unitId)->whereDate('session_date', today())->where('scheduled_start_at', '<', now())->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value])->count() : 0;

        return $appointments + $hd;
    }
}
