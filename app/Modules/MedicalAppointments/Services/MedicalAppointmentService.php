<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Services\ProfessionalCapabilityService;
use App\Modules\Clinical\Enums\TimelineEventCategory;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventType;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\MedicalRecordEpisode;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Services\SchedulingEngineService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalAppointmentService
{
    public function __construct(
        private readonly MedicalAppointmentAvailabilityService $availability,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
        private readonly ProfessionalCapabilityService $professionalCapabilities,
        private readonly SchedulingEngineService $schedulingEngine,
    ) {}

    public function create(Patient $patient, array $data, User $actor): MedicalAppointment
    {
        return DB::transaction(function () use ($patient, $data, $actor): MedicalAppointment {
            $startsAt = Carbon::parse($data['scheduled_at']);
            $duration = (int) ($data['duration_minutes'] ?? 30);
            $endsAt = Carbon::parse($data['scheduled_end_at'] ?? $startsAt->copy()->addMinutes($duration));
            $unitId = (int) ($data['unit_id'] ?? $patient->unit_id);
            $professionalId = (int) $data['professional_user_id'];
            $healthcareProfessional = isset($data['professional_id'])
                ? HealthcareProfessional::query()->findOrFail($data['professional_id'])
                : User::query()->findOrFail($professionalId)->healthcareProfessional;
            if ($healthcareProfessional) {
                $this->professionalCapabilities->ensureCanAttend($healthcareProfessional, $unitId);
                $professionalId = (int) ($healthcareProfessional->user_id ?: $professionalId);
            }
            $isUrgentFit = ($data['priority'] ?? null) === MedicalAppointmentPriority::Urgent->value || ($data['appointment_type'] ?? null) === MedicalAppointmentType::Urgent->value;

            $this->schedulingEngine->assertAllows(SchedulingContextType::MedicalAppointment->value, [
                'unit_id' => $unitId,
                'patient_id' => $patient->id,
                'professional_id' => $healthcareProfessional?->id,
                'professional_user_id' => $professionalId,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'urgent_fit' => $isUrgentFit,
                'justification' => $data['reason'] ?? null,
            ], $actor);

            $this->validateSlot($unitId, $professionalId, $startsAt, $endsAt, $isUrgentFit, $data['reason'] ?? null);

            $appointment = MedicalAppointment::query()->create([
                'unit_id' => $unitId,
                'patient_id' => $patient->id,
                'professional_user_id' => $professionalId,
                'professional_id' => $healthcareProfessional?->id,
                'appointment_number' => $data['appointment_number'] ?? $this->number(),
                'appointment_type' => $data['appointment_type'] ?? MedicalAppointmentType::FirstVisit->value,
                'status' => MedicalAppointmentStatus::Scheduled->value,
                'priority' => $data['priority'] ?? MedicalAppointmentPriority::Routine->value,
                'scheduled_at' => $startsAt,
                'scheduled_end_at' => $endsAt,
                'reason' => $data['reason'] ?? null,
                'clinical_indication' => $data['clinical_indication'] ?? null,
                'notes' => $data['notes'] ?? null,
                'rescheduled_from_id' => $data['rescheduled_from_id'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->audit->success('medical_appointment.created', $appointment, $this->meta($appointment));
            $this->timeline($appointment, 'Consulta agendada', TimelineEventSeverity::Info->value, $actor);
            $this->notify($appointment, 'Consulta agendada', 'Consulta médica agendada.');

            return $appointment->refresh();
        });
    }

    public function update(MedicalAppointment $appointment, array $data, User $actor): MedicalAppointment
    {
        return DB::transaction(function () use ($appointment, $data, $actor): MedicalAppointment {
            if (isset($data['scheduled_at']) || isset($data['scheduled_end_at']) || isset($data['professional_user_id'])) {
                $startsAt = Carbon::parse($data['scheduled_at'] ?? $appointment->scheduled_at);
                $endsAt = Carbon::parse($data['scheduled_end_at'] ?? $appointment->scheduled_end_at);
                $this->schedulingEngine->assertAllows(SchedulingContextType::MedicalAppointment->value, [
                    'unit_id' => (int) $appointment->unit_id,
                    'patient_id' => (int) $appointment->patient_id,
                    'professional_id' => (int) ($data['professional_id'] ?? $appointment->professional_id),
                    'professional_user_id' => (int) ($data['professional_user_id'] ?? $appointment->professional_user_id),
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'ignore_appointment_id' => $appointment->id,
                ], $actor);
                $this->validateSlot((int) $appointment->unit_id, (int) ($data['professional_user_id'] ?? $appointment->professional_user_id), $startsAt, $endsAt, false, null, $appointment->id);
            }

            $appointment->fill($data + ['updated_by' => $actor->id])->save();
            $this->audit->success('medical_appointment.updated', $appointment, $this->meta($appointment));

            return $appointment->refresh();
        });
    }

    public function validateSlot(int $unitId, int $professionalId, Carbon $startsAt, Carbon $endsAt, bool $urgentFit = false, ?string $justification = null, ?int $ignoreAppointmentId = null): void
    {
        if (! $urgentFit && ! $this->availability->withinActiveSchedule($unitId, $professionalId, $startsAt, $endsAt)) {
            throw ValidationException::withMessages(['scheduled_at' => 'Consulta fora da agenda ativa do profissional.']);
        }

        if ($this->availability->hasBlock($unitId, $professionalId, $startsAt, $endsAt)) {
            throw ValidationException::withMessages(['scheduled_at' => 'Há bloqueio de agenda no horário informado.']);
        }

        if ($this->availability->hasConflict($unitId, $professionalId, $startsAt, $endsAt, $ignoreAppointmentId)) {
            if (! $urgentFit || blank($justification)) {
                throw ValidationException::withMessages(['scheduled_at' => 'Profissional já possui consulta nesse horário. Encaixe urgente exige justificativa.']);
            }
        }
    }

    public function ensureMedicalRecord(MedicalAppointment $appointment, User $actor): ElectronicMedicalRecord
    {
        return ElectronicMedicalRecord::query()->firstOrCreate([
            'patient_id' => $appointment->patient_id,
            'status' => 'open',
        ], [
            'unit_id' => $appointment->unit_id,
            'record_number' => 'EMR-'.$appointment->patient_id.'-'.now()->format('YmdHis'),
            'opened_at' => now(),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    public function createEpisode(MedicalAppointment $appointment, User $actor): MedicalRecordEpisode
    {
        if ($appointment->episode_id) {
            return $appointment->episode;
        }

        $record = $this->ensureMedicalRecord($appointment, $actor);

        return MedicalRecordEpisode::query()->create([
            'unit_id' => $appointment->unit_id,
            'patient_id' => $appointment->patient_id,
            'medical_record_id' => $record->id,
            'title' => 'Consulta médica '.$appointment->appointment_number,
            'status' => 'open',
            'started_at' => now(),
            'metadata' => $this->meta($appointment),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    public function createCompletionEntry(MedicalAppointment $appointment, User $actor): MedicalRecordEntry
    {
        return MedicalRecordEntry::query()->create([
            'unit_id' => $appointment->unit_id,
            'patient_id' => $appointment->patient_id,
            'medical_record_id' => $appointment->medical_record_id,
            'episode_id' => $appointment->episode_id,
            'category' => 'medical',
            'entry_type' => 'clinical_note',
            'title' => 'Resumo de consulta médica',
            'content' => 'Consulta '.$appointment->appointment_number.' concluída. Motivo: '.($appointment->reason ?: '-').'. Indicação: '.($appointment->clinical_indication ?: '-').'.',
            'status' => 'finalized',
            'is_signed' => false,
            'recorded_at' => now(),
            'metadata' => $this->meta($appointment) + ['soap_route' => 'clinical.patients.medical-record.soap-notes.create'],
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    public function meta(MedicalAppointment $appointment): array
    {
        return [
            'appointment_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'professional_user_id' => $appointment->professional_user_id,
            'unit_id' => $appointment->unit_id,
            'status' => $appointment->status,
        ];
    }

    public function timeline(MedicalAppointment $appointment, string $title, string $severity, User $actor, ?string $description = null): void
    {
        PatientTimelineEvent::query()->create([
            'unit_id' => $appointment->unit_id,
            'patient_id' => $appointment->patient_id,
            'event_type' => TimelineEventType::Observation->value,
            'category' => TimelineEventCategory::Medical->value,
            'title' => $title,
            'description' => $description,
            'summary' => $appointment->display_type.' com '.$appointment->professional?->full_name,
            'source_type' => $appointment->getMorphClass(),
            'source_id' => $appointment->id,
            'source_label' => 'Agenda médica',
            'icon' => 'calendar-clock',
            'color' => $severity === TimelineEventSeverity::Warning->value ? 'amber' : 'blue',
            'severity' => $severity,
            'visibility' => TimelineEventVisibility::Normal->value,
            'is_system_generated' => true,
            'is_clinically_relevant' => true,
            'event_occurred_at' => now(),
            'recorded_at' => now(),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'metadata' => $this->meta($appointment),
        ]);
    }

    public function notify(MedicalAppointment $appointment, string $title, string $message, string $severity = 'info'): void
    {
        $this->notifications->notifyPermission('medical_appointments.view', [
            'title' => $title,
            'message' => $message,
            'category' => 'clinical',
            'severity' => $severity,
            'unit_id' => $appointment->unit_id,
            'metadata' => $this->meta($appointment),
            'action_url' => route('clinical.appointments.show', $appointment),
            'action_label' => 'Ver consulta',
        ]);
    }

    private function number(): string
    {
        return 'APPT-'.now()->format('Ymd').'-'.str_pad((string) (MedicalAppointment::query()->whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
