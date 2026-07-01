<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentBlockType;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentBlock;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentRescheduleService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentScheduleService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentService;
use App\Modules\MedicalAppointments\Services\MedicalAppointmentStatusService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MedicalAppointmentTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $doctor;

    private User $operator;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Agenda'));
        session(['current_unit_id' => $this->unitId]);
        $this->doctor = $this->userWithRole('doctor');
        $this->operator = $this->userWithRole('operator');
        $this->patient = Patient::query()->create(['unit_id' => $this->unitId, 'registration_number' => 'AGEN-'.uniqid(), 'full_name' => 'Paciente Agenda', 'birth_date' => now()->subYears(45), 'gender' => 'female', 'status' => 'active', 'active' => true, 'lgpd_consent' => true]);
    }

    public function test_creates_schedule_appointment_statuses_episode_timeline_audit_dashboard_rbac_and_multiunit(): void
    {
        $schedule = app(MedicalAppointmentScheduleService::class)->create($this->scheduleData(), $this->operator);
        $this->assertDatabaseHas('medical_appointment_schedules', ['id' => $schedule->id, 'professional_user_id' => $this->doctor->id]);

        $appointment = app(MedicalAppointmentService::class)->create($this->patient, $this->appointmentData(['scheduled_at' => today()->setTime(8, 0)]), $this->operator);
        $this->assertDatabaseHas('medical_appointments', ['id' => $appointment->id, 'status' => MedicalAppointmentStatus::Scheduled->value]);

        app(MedicalAppointmentStatusService::class)->confirm($appointment->refresh(), $this->operator);
        app(MedicalAppointmentStatusService::class)->checkIn($appointment->refresh(), $this->operator);
        app(MedicalAppointmentStatusService::class)->start($appointment->refresh(), $this->doctor);
        $this->assertNotNull($appointment->fresh()->episode_id);
        $this->assertDatabaseHas('medical_record_episodes', ['id' => $appointment->fresh()->episode_id, 'patient_id' => $this->patient->id]);

        app(MedicalAppointmentStatusService::class)->finish($appointment->refresh(), $this->doctor, 'Consulta finalizada sem intercorrências.');
        $this->assertSame(MedicalAppointmentStatus::Completed->value, $appointment->fresh()->status);
        $this->assertDatabaseHas('medical_record_entries', ['episode_id' => $appointment->fresh()->episode_id, 'title' => 'Resumo de consulta médica']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Atendimento concluído']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'medical_appointment.finished']);

        $overview = app(DashboardOverviewService::class)->getExecutiveMetrics($this->operator);
        $this->assertTrue($overview->contains('key', 'medical_appointments_today'));
        $this->assertTrue($this->operator->hasPermission('medical_appointments.create'));
        $this->assertTrue($this->doctor->hasPermission('medical_appointments.start'));

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Agenda'));
        $this->assertFalse(MedicalAppointment::query()->where('unit_id', $otherUnit)->exists());
    }

    public function test_conflict_block_cancel_no_show_reschedule_and_urgent_fit_rules(): void
    {
        app(MedicalAppointmentScheduleService::class)->create($this->scheduleData(), $this->operator);
        $first = app(MedicalAppointmentService::class)->create($this->patient, $this->appointmentData(['scheduled_at' => today()->setTime(9, 0)]), $this->operator);

        try {
            app(MedicalAppointmentService::class)->create($this->patient, $this->appointmentData(['scheduled_at' => today()->setTime(9, 0)]), $this->operator);
            $this->fail('Conflito de agenda deveria falhar.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $urgent = app(MedicalAppointmentService::class)->create($this->patient, $this->appointmentData(['scheduled_at' => today()->setTime(9, 0), 'appointment_type' => MedicalAppointmentType::Urgent->value, 'priority' => MedicalAppointmentPriority::Urgent->value, 'reason' => 'Encaixe urgente por piora clínica.']), $this->operator);
        $this->assertSame(MedicalAppointmentPriority::Urgent->value, $urgent->priority);

        MedicalAppointmentBlock::query()->create(['unit_id' => $this->unitId, 'professional_user_id' => $this->doctor->id, 'title' => 'Procedimento', 'starts_at' => today()->setTime(10, 0), 'ends_at' => today()->setTime(10, 30), 'block_type' => MedicalAppointmentBlockType::Procedure->value, 'active' => true]);
        try {
            app(MedicalAppointmentService::class)->create($this->patient, $this->appointmentData(['scheduled_at' => today()->setTime(10, 0)]), $this->operator);
            $this->fail('Bloqueio de agenda deveria falhar.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        app(MedicalAppointmentStatusService::class)->cancel($first->refresh(), 'Paciente solicitou remarcação.', $this->operator);
        $this->assertSame(MedicalAppointmentStatus::Cancelled->value, $first->fresh()->status);

        $noShow = app(MedicalAppointmentService::class)->create($this->patient, $this->appointmentData(['scheduled_at' => today()->setTime(11, 0)]), $this->operator);
        app(MedicalAppointmentStatusService::class)->noShow($noShow, $this->operator);
        $this->assertSame(MedicalAppointmentStatus::NoShow->value, $noShow->fresh()->status);

        $new = app(MedicalAppointmentRescheduleService::class)->reschedule($urgent->refresh(), $this->appointmentData(['scheduled_at' => today()->setTime(11, 30), 'reason' => 'Reagendamento solicitado.']), $this->operator);
        $this->assertSame($urgent->id, $new->rescheduled_from_id);
        $this->assertSame(MedicalAppointmentStatus::Rescheduled->value, $urgent->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'medical_appointment.rescheduled']);
    }

    public function test_routes_create_and_availability_work(): void
    {
        app(MedicalAppointmentScheduleService::class)->create($this->scheduleData(), $this->operator);

        $this->actingAs($this->operator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.appointments.index'))
            ->assertOk()
            ->assertSee('Consultas e retornos');

        $this->actingAs($this->operator)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('clinical.appointments.availability', ['professional_user_id' => $this->doctor->id, 'date' => today()->toDateString()]))
            ->assertOk()
            ->assertJsonStructure(['slots']);
    }

    private function scheduleData(): array
    {
        return ['unit_id' => $this->unitId, 'professional_user_id' => $this->doctor->id, 'name' => 'Agenda Teste', 'specialty' => 'Nefrologia', 'appointment_duration_minutes' => 30, 'start_time' => '08:00', 'end_time' => '12:00', 'weekdays' => [today()->dayOfWeekIso], 'active' => true];
    }

    private function appointmentData(array $overrides = []): array
    {
        $startsAt = $overrides['scheduled_at'] ?? today()->setTime(8, 0);

        return array_merge(['unit_id' => $this->unitId, 'professional_user_id' => $this->doctor->id, 'appointment_type' => MedicalAppointmentType::FirstVisit->value, 'priority' => MedicalAppointmentPriority::Routine->value, 'scheduled_at' => $startsAt, 'scheduled_end_at' => $startsAt->copy()->addMinutes(30), 'reason' => 'Avaliação clínica.'], $overrides);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }

    private function unitData(string $name): array
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'uuid')) {
            $data['uuid'] = (string) Str::uuid();
        }
        if (Schema::hasColumn('units', 'code')) {
            $data['code'] = 'AG'.random_int(1000, 9999);
        }
        if (Schema::hasColumn('units', 'legal_name')) {
            $data['legal_name'] = $name;
        }
        if (Schema::hasColumn('units', 'tax_id')) {
            $data['tax_id'] = (string) random_int(10000000000000, 99999999999999);
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }
        if (Schema::hasColumn('units', 'is_active')) {
            $data['is_active'] = true;
        }

        return $data;
    }
}
