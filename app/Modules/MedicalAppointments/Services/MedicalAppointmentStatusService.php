<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalAppointmentStatusService
{
    public function __construct(private readonly MedicalAppointmentService $appointments, private readonly AuditLogger $audit) {}

    public function confirm(MedicalAppointment $appointment, User $actor): MedicalAppointment
    {
        return $this->status($appointment, MedicalAppointmentStatus::Confirmed->value, [], $actor, 'medical_appointment.confirmed', 'Consulta confirmada');
    }

    public function checkIn(MedicalAppointment $appointment, User $actor): MedicalAppointment
    {
        return $this->status($appointment, MedicalAppointmentStatus::CheckedIn->value, ['checked_in_at' => now()], $actor, 'medical_appointment.checked_in', 'Check-in realizado');
    }

    public function start(MedicalAppointment $appointment, User $actor): MedicalAppointment
    {
        if (! in_array($appointment->status, [MedicalAppointmentStatus::Confirmed->value, MedicalAppointmentStatus::CheckedIn->value, MedicalAppointmentStatus::Scheduled->value], true)) {
            throw ValidationException::withMessages(['status' => 'Consulta não pode ser iniciada neste status.']);
        }

        return DB::transaction(function () use ($appointment, $actor): MedicalAppointment {
            $episode = $this->appointments->createEpisode($appointment, $actor);
            $appointment->forceFill([
                'status' => MedicalAppointmentStatus::InProgress->value,
                'started_at' => now(),
                'medical_record_id' => $episode->medical_record_id,
                'episode_id' => $episode->id,
                'updated_by' => $actor->id,
            ])->save();
            $this->audit->success('medical_appointment.started', $appointment, $this->appointments->meta($appointment));
            $this->appointments->timeline($appointment, 'Atendimento iniciado', TimelineEventSeverity::Info->value, $actor);

            return $appointment->refresh();
        });
    }

    public function finish(MedicalAppointment $appointment, User $actor, ?string $notes = null): MedicalAppointment
    {
        if ($appointment->status !== MedicalAppointmentStatus::InProgress->value) {
            throw ValidationException::withMessages(['status' => 'Somente atendimento em andamento pode ser finalizado.']);
        }

        return DB::transaction(function () use ($appointment, $actor, $notes): MedicalAppointment {
            $appointment->forceFill([
                'status' => MedicalAppointmentStatus::Completed->value,
                'finished_at' => now(),
                'notes' => $notes ?? $appointment->notes,
                'updated_by' => $actor->id,
            ])->save();
            $appointment->episode?->forceFill(['status' => 'closed', 'ended_at' => now(), 'updated_by' => $actor->id])->save();
            $this->appointments->createCompletionEntry($appointment->refresh(), $actor);
            $this->audit->success('medical_appointment.finished', $appointment, $this->appointments->meta($appointment));
            $this->appointments->timeline($appointment, 'Atendimento concluído', TimelineEventSeverity::Info->value, $actor);

            return $appointment->refresh();
        });
    }

    public function cancel(MedicalAppointment $appointment, string $reason, User $actor): MedicalAppointment
    {
        return $this->status($appointment, MedicalAppointmentStatus::Cancelled->value, ['cancelled_at' => now(), 'cancellation_reason' => $reason], $actor, 'medical_appointment.cancelled', 'Consulta cancelada', $reason, 'warning');
    }

    public function noShow(MedicalAppointment $appointment, User $actor): MedicalAppointment
    {
        return $this->status($appointment, MedicalAppointmentStatus::NoShow->value, ['no_show_at' => now()], $actor, 'medical_appointment.no_show', 'Falta registrada', null, 'warning');
    }

    private function status(MedicalAppointment $appointment, string $status, array $data, User $actor, string $event, string $timelineTitle, ?string $description = null, string $severity = 'info'): MedicalAppointment
    {
        $appointment->forceFill($data + ['status' => $status, 'updated_by' => $actor->id])->save();
        $this->audit->success($event, $appointment, $this->appointments->meta($appointment) + ['reason' => $description]);
        $this->appointments->timeline($appointment->refresh(), $timelineTitle, $severity, $actor, $description);
        $this->appointments->notify($appointment, $timelineTitle, $description ?: $timelineTitle, $severity);

        return $appointment->refresh();
    }
}
