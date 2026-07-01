<?php

namespace Tests\Feature\Dialysis;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DialysisPrescriptionTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Prescrição HD'));
    }

    public function test_creates_finalizes_current_prescription_and_records_prontuario_timeline_audit(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.patients.prescriptions.store', $patient), $this->payload())
            ->assertRedirect();

        $prescription = DialysisPrescription::query()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertSame(DialysisPrescriptionStatus::Draft->value, $prescription->status);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('dialysis.patients.prescriptions.finalize', [$patient, $prescription]))
            ->assertRedirect();

        $this->assertTrue($prescription->refresh()->is_current);
        $this->assertSame(DialysisPrescriptionStatus::Active->value, $prescription->status);
        $this->assertDatabaseHas('medical_record_entries', ['patient_id' => $patient->id, 'title' => 'Prescrição dialítica finalizada']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $patient->id, 'title' => 'Prescrição dialítica finalizada']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_prescription.finalized']);
    }

    public function test_new_version_replaces_previous_and_expired_dashboard_metric(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $previous = DialysisPrescription::query()->create($this->prescriptionData($patient, ['status' => DialysisPrescriptionStatus::Active->value, 'is_current' => true]));
        DialysisPrescription::query()->create($this->prescriptionData($patient, ['prescription_number' => 'DP-OLD', 'status' => DialysisPrescriptionStatus::Expired->value, 'is_current' => false, 'valid_until' => today()->subDay()]));

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.patients.prescriptions.new-version', [$patient, $previous]), $this->payload(['blood_flow_rate' => 320]))
            ->assertRedirect();

        $this->assertSame(DialysisPrescriptionStatus::Replaced->value, $previous->refresh()->status);
        $this->assertFalse($previous->is_current);
        $this->assertDatabaseHas('dialysis_prescriptions', ['patient_id' => $patient->id, 'version' => 2, 'status' => DialysisPrescriptionStatus::Draft->value]);

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($doctor)->keyBy('key');
        $this->assertSame('1', $metrics->get('dialysis_expired_prescriptions')['value']);
    }

    public function test_applies_snapshot_to_session_and_requires_override_reason(): void
    {
        $nurse = $this->userWithRole('nurse');
        $patient = $this->patient();
        [, , $station, $machine] = $this->facility();
        $prescription = DialysisPrescription::query()->create($this->prescriptionData($patient, ['status' => DialysisPrescriptionStatus::Active->value, 'is_current' => true]));
        $session = HemodialysisSession::query()->create($this->sessionData($patient, $station, $machine));

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sessions.apply-prescription', $session), ['dialysis_prescription_id' => $prescription->id])
            ->assertRedirect();

        $this->assertDatabaseHas('hemodialysis_session_prescriptions', ['hemodialysis_session_id' => $session->id, 'dialysis_prescription_id' => $prescription->id, 'has_overrides' => false]);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sessions.override-prescription', $session), ['dialysis_prescription_id' => $prescription->id, 'override_data' => ['target_ultrafiltration' => 2000]])
            ->assertSessionHasErrors('override_reason');

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sessions.override-prescription', $session), ['dialysis_prescription_id' => $prescription->id, 'override_reason' => 'Hipotensão na chegada', 'override_data' => ['target_ultrafiltration' => 2000]])
            ->assertRedirect();

        $this->assertDatabaseHas('hemodialysis_session_prescriptions', ['hemodialysis_session_id' => $session->id, 'has_overrides' => true]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'session_prescription.overridden']);
    }

    public function test_rbac_and_multiunit_protection(): void
    {
        $auditor = $this->userWithRole('auditor');
        $operator = $this->userWithRole('operator');
        $patient = $this->patient();
        $prescription = DialysisPrescription::query()->create($this->prescriptionData($patient));

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.patients.prescriptions.show', [$patient, $prescription]))
            ->assertOk();

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.patients.prescriptions.store', $patient), $this->payload())
            ->assertForbidden();

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra unidade HD'));
        $otherPatient = $this->patient(['unit_id' => $otherUnit, 'registration_number' => 'HD-OTHER', 'cpf' => '91000000009']);
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.patients.prescriptions.index', $otherPatient))
            ->assertForbidden();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['valid_from' => today()->format('Y-m-d'), 'valid_until' => today()->addMonth()->format('Y-m-d'), 'session_duration_minutes' => 240, 'sessions_per_week' => 3, 'dry_weight' => 70.5, 'target_ultrafiltration' => 2500, 'blood_flow_rate' => 300, 'dialysate_flow_rate' => 500, 'dialyzer' => 'High flux 1.8', 'sodium' => 138, 'potassium' => 2, 'calcium' => 3, 'bicarbonate' => 32, 'dialysate_temperature' => 36.5, 'anticoagulation_type' => 'unfractionated_heparin', 'heparin_initial_dose' => 2000, 'heparin_maintenance_dose' => 500, 'heparin_stop_before_end_minutes' => 30, 'nursing_instructions' => 'Monitorar PA.'], $overrides);
    }

    private function prescriptionData(Patient $patient, array $overrides = []): array
    {
        return array_merge($this->payload(), ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'prescription_number' => 'DP-TST-001', 'status' => DialysisPrescriptionStatus::Draft->value, 'version' => 1, 'is_current' => false, 'prescribed_at' => now()], $overrides);
    }

    private function sessionData(Patient $patient, DialysisStation $station, DialysisMachine $machine): array
    {
        return ['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'sector_id' => $station->sector_id, 'room_id' => $station->room_id, 'station_id' => $station->id, 'machine_id' => $machine->id, 'session_number' => 'HD-TST-001', 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::Scheduled->value, 'session_type' => HemodialysisSessionType::Routine->value];
    }

    private function facility(): array
    {
        $sector = DialysisSector::query()->create(['unit_id' => $this->unitId, 'name' => 'Setor B', 'code' => 'HD-B', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true]);
        $room = DialysisRoom::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'name' => 'Sala B', 'code' => 'SALA-B', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true]);
        $station = DialysisStation::query()->create(['unit_id' => $this->unitId, 'room_id' => $room->id, 'sector_id' => $sector->id, 'name' => 'Poltrona B1', 'code' => 'PB1', 'station_number' => 1, 'station_type' => DialysisStationType::Chair->value, 'status' => DialysisStationStatus::Available->value, 'active' => true, 'available' => true]);
        $machine = DialysisMachine::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'station_id' => $station->id, 'code' => 'HD-MQ-PRESC', 'manufacturer' => 'Fresenius', 'model' => '5008', 'serial_number' => 'PRESC-SER-001', 'status' => DialysisMachineStatus::Available->value, 'active' => true, 'available' => true, 'blocked' => false]);

        return [$sector, $room, $station, $machine];
    }

    private function patient(array $overrides = []): Patient
    {
        return Patient::query()->create(array_merge(['unit_id' => $this->unitId, 'registration_number' => 'HD-PAT-001', 'full_name' => 'Paciente Prescrição', 'birth_date' => now()->subYears(50)->toDateString(), 'gender' => PatientGender::Male->value, 'cpf' => '91000000001', 'status' => PatientStatus::Active->value, 'active' => true, 'is_active' => true, 'lgpd_consent' => true], $overrides));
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
