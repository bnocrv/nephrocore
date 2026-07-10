<?php

namespace Tests\Feature\Operations;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Administration\Enums\HealthcareProfessionalStatus;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Models\ProfessionalRoster;
use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingConflictType;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Models\SchedulingConflict;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OperationalRealtimePanelTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Operacional'));
    }

    public function test_panel_and_live_data_return_operational_structure(): void
    {
        $nurse = $this->userWithRole('nurse');
        [, , $station, $machine] = $this->facility();
        $session = $this->hdSession($station, $machine);
        $this->appointment($nurse);
        $this->monitoringAlert($session);
        $this->machineEvent($machine);
        $this->schedulingConflict($session->patient_id);
        $this->rosterShift($nurse);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('operations.realtime-panel.index'))
            ->assertOk()
            ->assertSee('Painel operacional em tempo real')
            ->assertSee('Unidade Operacional');

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('operations.realtime-panel.data'))
            ->assertOk()
            ->assertJsonStructure(['unit', 'status', 'kpis', 'summary', 'unit_snapshot', 'flow', 'alerts', 'critical_events', 'hd_sessions', 'appointments', 'professionals_on_duty', 'settings', 'last_updated_at'])
            ->assertJsonPath('summary.hd_in_progress', 1)
            ->assertJsonPath('summary.critical_events', 1)
            ->assertJsonPath('unit_snapshot.stations.occupied', 1);
    }

    public function test_rbac_and_polling_do_not_create_audit_noise(): void
    {
        $auditor = $this->userWithRole('auditor');
        $operator = $this->userWithRole('operator');

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('operations.realtime-panel.index'))
            ->assertOk();

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('operations.realtime-panel.data'))
            ->assertForbidden();

        $before = AuditLog::query()->count();
        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])->getJson(route('operations.realtime-panel.data'))->assertOk();
        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])->getJson(route('operations.realtime-panel.data'))->assertOk();
        $this->assertSame($before, AuditLog::query()->count());
    }

    public function test_multiunit_filter_and_dashboard_integration(): void
    {
        $admin = $this->userWithRole('administrator');
        [, , $station, $machine] = $this->facility();
        $this->hdSession($station, $machine);

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Unidade'));
        $patient = $this->patient($otherUnit, 'Paciente Outra Unidade');
        HemodialysisSession::query()->create([
            'unit_id' => $otherUnit,
            'patient_id' => $patient->id,
            'session_number' => 'HD-OUT',
            'session_date' => today(),
            'shift' => HemodialysisSessionShift::Morning->value,
            'status' => HemodialysisSessionStatus::InProgress->value,
            'session_type' => HemodialysisSessionType::Routine->value,
        ]);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('operations.realtime-panel.data'))
            ->assertOk()
            ->assertJsonPath('summary.hd_in_progress', 1);

        $cards = app(DashboardOverviewService::class)->getModuleCardsForUser($admin)->pluck('title')->all();
        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($admin)->pluck('key')->all();
        $this->assertContains('Operação em tempo real', $cards);
        $this->assertContains('operations_panel_status', $metrics);
    }

    public function test_snapshot_alerts_and_flow_endpoints(): void
    {
        $admin = $this->userWithRole('administrator');
        [, , $station, $machine] = $this->facility();
        $session = $this->hdSession($station, $machine);
        $this->monitoringAlert($session);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('operations.realtime-panel.unit-snapshot'))
            ->assertOk()
            ->assertJsonStructure(['unit_id', 'rooms', 'stations', 'machines', 'tdms']);

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('operations.realtime-panel.alerts'))
            ->assertOk()
            ->assertJsonPath('alerts.0.source', 'monitoring');

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('operations.realtime-panel.flow'))
            ->assertOk()
            ->assertJsonStructure(['flow', 'last_updated_at']);

        $this->assertTrue(AuditLog::query()->where('event', 'operations.realtime_panel.snapshot_viewed')->exists());
    }

    private function facility(): array
    {
        $sector = DialysisSector::query()->create(['unit_id' => $this->unitId, 'name' => 'Setor Operacional', 'code' => 'OP-A', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true]);
        $room = DialysisRoom::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'name' => 'Sala Operacional', 'code' => 'OP-1', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true]);
        $station = DialysisStation::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'name' => 'Poltrona OP', 'code' => 'OP01', 'station_number' => 1, 'station_type' => DialysisStationType::Chair->value, 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true]);
        $machine = DialysisMachine::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'station_id' => $station->id, 'code' => 'MQ-OP', 'manufacturer' => 'Fresenius', 'model' => '5008', 'serial_number' => 'MQ-OP-1', 'status' => DialysisMachineStatus::InUse->value, 'active' => true, 'available' => false, 'blocked' => false, 'supports_tdms' => true]);

        return [$sector, $room, $station, $machine];
    }

    private function patient(int $unitId, string $name = 'Paciente Operacional'): Patient
    {
        return Patient::query()->create(['unit_id' => $unitId, 'full_name' => $name, 'registration_number' => 'OP-'.uniqid(), 'birth_date' => now()->subYears(45), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
    }

    private function hdSession(DialysisStation $station, DialysisMachine $machine): HemodialysisSession
    {
        return HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient($this->unitId)->id, 'sector_id' => $station->sector_id, 'room_id' => $station->room_id, 'station_id' => $station->id, 'machine_id' => $machine->id, 'session_number' => 'HD-OP-'.uniqid(), 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value, 'scheduled_start_at' => now()->subHour(), 'started_at' => now()->subMinutes(30)]);
    }

    private function appointment(User $professional): void
    {
        MedicalAppointment::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient($this->unitId, 'Paciente Consulta')->id, 'professional_user_id' => $professional->id, 'appointment_number' => 'AP-'.uniqid(), 'appointment_type' => MedicalAppointmentType::FollowUp->value, 'status' => MedicalAppointmentStatus::Confirmed->value, 'priority' => MedicalAppointmentPriority::Routine->value, 'scheduled_at' => now()->subMinutes(20), 'scheduled_end_at' => now()->addMinutes(20)]);
    }

    private function monitoringAlert(HemodialysisSession $session): void
    {
        HemodialysisMonitoringAlert::query()->create(['unit_id' => $this->unitId, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'alert_type' => MonitoringAlertType::BloodPressure->value, 'alert_level' => MonitoringAlertLevel::Critical->value, 'title' => 'Alerta crítico HD', 'message' => 'Pressão em faixa crítica.', 'source' => 'manual', 'triggered_at' => now()->subMinutes(5), 'status' => MonitoringAlertStatus::Open->value, 'requires_action' => true]);
    }

    private function machineEvent(DialysisMachine $machine): void
    {
        DialysisMachineEvent::query()->create(['unit_id' => $this->unitId, 'machine_id' => $machine->id, 'event_type' => DialysisMachineEventType::Failure->value, 'severity' => DialysisMachineEventSeverity::Critical->value, 'title' => 'Falha técnica', 'occurred_at' => now()->subMinutes(4), 'status' => DialysisMachineEventStatus::Open->value]);
    }

    private function schedulingConflict(int $patientId): void
    {
        SchedulingConflict::query()->create(['unit_id' => $this->unitId, 'conflict_type' => SchedulingConflictType::PatientOverlap->value, 'context_type' => SchedulingContextType::MedicalAppointment->value, 'severity' => SchedulingSeverity::Critical->value, 'title' => 'Conflito crítico', 'description' => 'Sobreposição detectada.', 'patient_id' => $patientId, 'starts_at' => now(), 'ends_at' => now()->addHour(), 'status' => SchedulingConflictStatus::Open->value]);
    }

    private function rosterShift(User $user): void
    {
        $professional = HealthcareProfessional::query()->create(['user_id' => $user->id, 'full_name' => $user->full_name, 'professional_type' => 'nurse', 'professional_status' => HealthcareProfessionalStatus::Active->value, 'active' => true]);
        $roster = ProfessionalRoster::query()->create(['unit_id' => $this->unitId, 'name' => 'Escala operacional', 'roster_type' => 'nursing', 'starts_on' => today(), 'ends_on' => today(), 'status' => 'published']);
        ProfessionalRosterShift::query()->create(['unit_id' => $this->unitId, 'roster_id' => $roster->id, 'professional_id' => $professional->id, 'role_name' => 'Enfermagem', 'shift_date' => today(), 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(4), 'status' => 'scheduled', 'coverage_type' => 'regular', 'required' => true]);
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
        if (Schema::hasColumn('units', 'is_active')) {
            $data['is_active'] = true;
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return $data;
    }
}
