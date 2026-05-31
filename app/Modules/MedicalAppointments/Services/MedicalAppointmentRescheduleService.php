<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Illuminate\Support\Facades\DB;

class MedicalAppointmentRescheduleService
{
    public function __construct(private readonly MedicalAppointmentService $appointments, private readonly AuditLogger $audit) {}

    public function reschedule(MedicalAppointment $appointment, array $data, User $actor): MedicalAppointment
    {
        return DB::transaction(function () use ($appointment, $data, $actor): MedicalAppointment {
            $new = $this->appointments->create($appointment->patient, $data + [
                'unit_id' => $appointment->unit_id,
                'patient_id' => $appointment->patient_id,
                'appointment_type' => $data['appointment_type'] ?? $appointment->appointment_type,
                'priority' => $data['priority'] ?? $appointment->priority,
                'clinical_indication' => $data['clinical_indication'] ?? $appointment->clinical_indication,
                'rescheduled_from_id' => $appointment->id,
            ], $actor);

            $appointment->forceFill(['status' => MedicalAppointmentStatus::Rescheduled->value, 'updated_by' => $actor->id])->save();
            $this->audit->success('medical_appointment.rescheduled', $appointment, $this->appointments->meta($appointment) + ['new_appointment_id' => $new->id]);
            $this->appointments->timeline($appointment, 'Consulta reagendada', TimelineEventSeverity::Warning->value, $actor, 'Nova consulta: '.$new->appointment_number);
            $this->appointments->notify($new, 'Consulta reagendada', 'Consulta reagendada a partir de '.$appointment->appointment_number, 'warning');

            return $new;
        });
    }
}
