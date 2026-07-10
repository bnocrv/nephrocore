<?php

namespace Tests\Feature\Dialysis;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationCompositeStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentType;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Enums\LiveSessionStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use App\Modules\Dialysis\Models\HemodialysisSessionLiveSnapshot;
use App\Modules\Dialysis\Services\DialysisRoomKpiService;
use App\Modules\Dialysis\Services\DialysisRoomStatusService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DialysisRoomDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Sala HD'));
    }

    public function test_dashboard_and_json_structure_work_with_real_data(): void
    {
        $nurse = $this->userWithRole('nurse');
        [, $room, $station] = $this->facility();
        $session = $this->hdSession($station, HemodialysisSessionStatus::InProgress->value);
        $this->snapshot($session);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.room-dashboard.index'))
            ->assertOk()
            ->assertSee('Sala de hemodiálise em operação')
            ->assertSee($station->code);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.data', ['room_id' => $room->id, 'shift' => HemodialysisSessionShift::Morning->value]))
            ->assertOk()
            ->assertJsonStructure(['rooms', 'selected_room', 'kpis', 'stations', 'alerts', 'critical_events', 'last_updated_at'])
            ->assertJsonPath('stations.0.composite_status.value', DialysisStationCompositeStatus::InSession->value)
            ->assertJsonPath('stations.0.patient.display_name', 'Paciente HD');
    }

    public function test_composite_status_available_attention_and_critical(): void
    {
        [, , $station] = $this->facility();
        $service = app(DialysisRoomStatusService::class);

        $this->assertSame(DialysisStationCompositeStatus::Available, $service->compositeStatus($station, null, null, collect(), collect()));

        $session = $this->hdSession($station, HemodialysisSessionStatus::InProgress->value);
        $warning = $this->alert($session, MonitoringAlertLevel::Warning->value);
        $this->assertSame(DialysisStationCompositeStatus::Attention, $service->compositeStatus($station, null, $session, collect([$warning]), collect()));

        $critical = $this->alert($session, MonitoringAlertLevel::Critical->value, ['title' => 'Hipotensão crítica']);
        $this->assertSame(DialysisStationCompositeStatus::Critical, $service->compositeStatus($station, null, $session, collect([$critical]), collect()));
    }

    public function test_kpis_rbac_multiunit_polling_audit_and_quick_view(): void
    {
        $nurse = $this->userWithRole('nurse');
        $auditor = $this->userWithRole('auditor');
        [, $room, $station] = $this->facility();
        $session = $this->hdSession($station, HemodialysisSessionStatus::InProgress->value, ['requires_medical_review' => true]);
        $this->snapshot($session);
        $this->alert($session, MonitoringAlertLevel::Critical->value);
        $this->incident($session);

        $kpis = app(DialysisRoomKpiService::class)->kpis(['date' => today()->toDateString(), 'room_id' => $room->id, 'shift' => HemodialysisSessionShift::Morning->value]);
        $this->assertSame(1, $kpis['sessions_in_progress']['raw']);
        $this->assertSame(1, $kpis['active_alerts']['raw']);
        $this->assertSame(1, $kpis['critical_events']['raw']);

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.room-dashboard.index'))
            ->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.data'))
            ->assertForbidden();

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.data'))
            ->assertOk();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.data'))
            ->assertOk();
        $this->assertSame(1, DB::table('audit_logs')
            ->where('event', 'dialysis_room_dashboard.live_data_accessed')
            ->where('user_id', $nurse->id)
            ->count());

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.sessions.quick-view', $session))
            ->assertOk()
            ->assertJsonPath('patient.display_name', 'Paciente HD');

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Unidade HD'));
        $otherSession = $this->hdSession($station, HemodialysisSessionStatus::InProgress->value, ['unit_id' => $otherUnit, 'session_number' => 'HD-OUT']);
        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.sessions.quick-view', $otherSession))
            ->assertForbidden();
    }

    public function test_session_creation_rejects_patient_from_other_unit(): void
    {
        $nurse = $this->userWithRole('nurse');
        [, , $station] = $this->facility();
        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Unidade Sessão'));
        $patient = Patient::query()->create([
            'unit_id' => $otherUnit,
            'full_name' => 'Paciente Outra Unidade',
            'registration_number' => 'REG-OUT-'.uniqid(),
            'birth_date' => now()->subYears(50),
            'gender' => PatientGender::Female->value,
            'status' => PatientStatus::Active->value,
            'active' => true,
            'lgpd_consent' => true,
        ]);

        $this->actingAs($nurse)
            ->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sessions.store'), [
                'patient_id' => $patient->id,
                'session_date' => today()->toDateString(),
                'shift' => HemodialysisSessionShift::Morning->value,
                'session_type' => HemodialysisSessionType::Routine->value,
                'station_id' => $station->id,
            ])
            ->assertSessionHasErrors('patient_id');
    }

    public function test_filter_by_room_shift_status_and_completed_status(): void
    {
        $operator = $this->userWithRole('operator');
        [, $room, $station] = $this->facility();
        $this->hdSession($station, HemodialysisSessionStatus::Completed->value, ['session_number' => 'HD-COMP', 'started_at' => now()->subHours(4), 'ended_at' => now()->subMinutes(20)]);

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->getJson(route('dialysis.room-dashboard.data', [
                'room_id' => $room->id,
                'shift' => HemodialysisSessionShift::Morning->value,
                'status' => DialysisStationCompositeStatus::Completed->value,
            ]))
            ->assertOk()
            ->assertJsonPath('stations.0.composite_status.value', DialysisStationCompositeStatus::Completed->value)
            ->assertJsonPath('stations.0.patient.display_name', 'Paciente protegido');
    }

    private function facility(): array
    {
        $sector = DialysisSector::query()->create(['unit_id' => $this->unitId, 'name' => 'Setor A', 'code' => 'HD-A', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true]);
        $room = DialysisRoom::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'name' => 'Sala A', 'code' => 'SALA-A', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true]);
        $station = DialysisStation::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'name' => 'Poltrona 1', 'code' => 'P01', 'station_number' => 1, 'station_type' => DialysisStationType::Chair->value, 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true, 'has_water_point' => true]);
        DialysisMachine::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'station_id' => $station->id, 'code' => 'MQ01', 'manufacturer' => 'Fresenius', 'model' => '4008S', 'serial_number' => 'SALA-HD-01', 'status' => DialysisMachineStatus::InUse->value, 'active' => true, 'available' => false, 'blocked' => false]);

        return [$sector, $room, $station->refresh()];
    }

    private function hdSession(DialysisStation $station, string $status, array $overrides = []): HemodialysisSession
    {
        $patient = Patient::query()->create(['unit_id' => $this->unitId, 'full_name' => 'Paciente HD', 'registration_number' => 'REG-HD-'.uniqid(), 'birth_date' => now()->subYears(52), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
        $machine = $station->machine;

        return HemodialysisSession::query()->create(array_merge([
            'unit_id' => $this->unitId,
            'patient_id' => $patient->id,
            'sector_id' => $station->sector_id,
            'room_id' => $station->room_id,
            'station_id' => $station->id,
            'machine_id' => $machine?->id,
            'session_number' => 'HD-001',
            'session_date' => today(),
            'shift' => HemodialysisSessionShift::Morning->value,
            'status' => $status,
            'session_type' => HemodialysisSessionType::Routine->value,
            'scheduled_start_at' => now()->subHour(),
            'started_at' => $status === HemodialysisSessionStatus::InProgress->value ? now()->subMinutes(45) : null,
            'target_ultrafiltration' => 2500,
            'requires_medical_review' => false,
        ], $overrides));
    }

    private function snapshot(HemodialysisSession $session): void
    {
        HemodialysisSessionLiveSnapshot::query()->create(['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'snapshot_at' => now(), 'status' => LiveSessionStatus::Stable->value, 'elapsed_minutes' => 45, 'systolic_bp' => 118, 'diastolic_bp' => 74, 'heart_rate' => 82, 'ultrafiltration_volume' => 850]);
    }

    private function alert(HemodialysisSession $session, string $level, array $overrides = []): HemodialysisMonitoringAlert
    {
        return HemodialysisMonitoringAlert::query()->create(array_merge(['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'machine_id' => $session->machine_id, 'station_id' => $session->station_id, 'alert_type' => MonitoringAlertType::BloodPressure->value, 'alert_level' => $level, 'title' => 'Alerta HD', 'message' => 'Monitoramento em atenção', 'source' => 'manual', 'triggered_at' => now()->subMinutes(12), 'status' => MonitoringAlertStatus::Open->value, 'requires_action' => true], $overrides));
    }

    private function incident(HemodialysisSession $session): void
    {
        HemodialysisSessionIncident::query()->create(['unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'incident_type' => HemodialysisIncidentType::Hypotension->value, 'severity' => HemodialysisIncidentSeverity::Critical->value, 'title' => 'Hipotensão grave', 'occurred_at' => now()->subMinutes(10), 'requires_medical_review' => true, 'status' => HemodialysisIncidentStatus::Open->value]);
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
