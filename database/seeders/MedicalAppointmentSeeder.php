<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentBlockType;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentBlock;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MedicalAppointmentSeeder extends Seeder
{
    public function run(): void
    {
        $unitId = DB::table('units')->value('id');
        $doctor = User::query()->where('role', 'doctor')->first() ?: User::query()->first();
        $patient = Patient::query()->where('unit_id', $unitId)->first();

        if (! $unitId || ! $doctor || ! $patient) {
            return;
        }

        MedicalAppointmentSchedule::query()->updateOrCreate(
            ['unit_id' => $unitId, 'professional_user_id' => $doctor->id, 'name' => 'Agenda Nefrologia'],
            ['specialty' => 'Nefrologia', 'appointment_duration_minutes' => 30, 'start_time' => '08:00', 'end_time' => '12:00', 'weekdays' => [1, 2, 3, 4, 5], 'active' => true, 'metadata' => ['seeded' => true]]
        );

        $rows = [
            [today()->setTime(8, 0), MedicalAppointmentType::FirstVisit->value, MedicalAppointmentPriority::Routine->value, 'Avaliação nefrológica'],
            [today()->setTime(9, 0), MedicalAppointmentType::Return->value, MedicalAppointmentPriority::Priority->value, 'Retorno de exames'],
            [today()->setTime(11, 30), MedicalAppointmentType::Urgent->value, MedicalAppointmentPriority::Urgent->value, 'Encaixe urgente justificado'],
        ];

        foreach ($rows as $index => [$startsAt, $type, $priority, $reason]) {
            MedicalAppointment::query()->updateOrCreate(
                ['appointment_number' => 'APPT-SEED-'.($index + 1)],
                [
                    'unit_id' => $unitId,
                    'patient_id' => $patient->id,
                    'professional_user_id' => $doctor->id,
                    'appointment_type' => $type,
                    'status' => MedicalAppointmentStatus::Scheduled->value,
                    'priority' => $priority,
                    'scheduled_at' => $startsAt,
                    'scheduled_end_at' => $startsAt->copy()->addMinutes(30),
                    'reason' => $reason,
                    'clinical_indication' => 'Consulta criada pelo seeder institucional.',
                    'metadata' => ['seeded' => true],
                ]
            );
        }

        MedicalAppointmentBlock::query()->updateOrCreate(
            ['unit_id' => $unitId, 'professional_user_id' => $doctor->id, 'title' => 'Reunião clínica'],
            ['reason' => 'Discussão de casos', 'starts_at' => today()->setTime(12, 0), 'ends_at' => today()->setTime(13, 0), 'block_type' => MedicalAppointmentBlockType::Meeting->value, 'active' => true]
        );
    }
}
