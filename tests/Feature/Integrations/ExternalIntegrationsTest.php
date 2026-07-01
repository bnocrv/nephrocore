<?php

namespace Tests\Feature\Integrations;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\LaboratoryResultImportService;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisRoomType;
use App\Modules\Dialysis\Enums\DialysisSectorType;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExternalIntegrationsTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Integrações', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actor = $this->user('master');
        session(['current_unit_id' => $this->unitId]);
    }

    public function test_tdms_endpoint_ingests_machine_measurement(): void
    {
        config(['services.tdms.token' => 'secret-test', 'services.tdms.actor_email' => $this->actor->email]);
        [$patient, $machine, $session] = $this->dialysisContext();

        $this->postJson(route('integrations.tdms.measurements.store'), [
            'session_uuid' => $session->uuid,
            'machine_code' => $machine->code,
            'event_id' => 'TDMS-001',
            'source' => 'tdms_prepared',
            'vitals' => ['systolic_bp' => 82, 'diastolic_bp' => 50, 'heart_rate' => 92],
            'therapy' => ['blood_flow_rate' => 320, 'dialysate_flow_rate' => 500, 'ultrafiltration_volume' => 1.2],
        ], ['Authorization' => 'Bearer secret-test'])->assertAccepted()->assertJsonPath('critical', true);

        $this->assertDatabaseHas('hemodialysis_session_measurements', [
            'hemodialysis_session_id' => $session->id,
            'patient_id' => $patient->id,
            'source_identifier' => 'TDMS-001',
            'is_machine_generated' => true,
            'is_critical' => true,
        ]);
        $this->assertDatabaseHas('hemodialysis_session_live_snapshots', ['hemodialysis_session_id' => $session->id, 'patient_id' => $patient->id]);
    }

    public function test_laboratory_csv_import_records_exam_result(): void
    {
        $patient = Patient::query()->create(['unit_id' => $this->unitId, 'registration_number' => 'LAB-1', 'full_name' => 'Paciente Laboratório', 'gender' => 'female', 'status' => 'active', 'active' => true]);
        $record = ElectronicMedicalRecord::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'record_number' => 'LAB-1', 'status' => 'open', 'opened_at' => now(), 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id]);
        $request = ExamRequest::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'medical_record_id' => $record->id, 'request_number' => 'REQ-LAB-1', 'status' => 'requested', 'priority' => 'routine', 'requested_at' => now(), 'requested_by' => $this->actor->id, 'created_by' => $this->actor->id]);
        $item = ExamRequestItem::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'exam_request_id' => $request->id, 'exam_name' => 'Potássio', 'exam_code' => 'K', 'category' => ExamCategory::Electrolytes->value, 'status' => 'pending', 'priority' => 'routine', 'created_by' => $this->actor->id]);
        $path = storage_path('framework/testing/lab-import-'.Str::random(6).'.csv');
        file_put_contents($path, "request_number,exam_code,result_value,result_unit,reference_range,is_abnormal,is_critical,critical_reason\nREQ-LAB-1,K,6.4,mEq/L,3.5-5.1,true,true,Hipercalemia\n");

        $summary = app(LaboratoryResultImportService::class)->importCsv($path, $this->actor);

        @unlink($path);
        $this->assertSame(1, $summary['imported'], json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->assertDatabaseHas('exam_request_items', ['id' => $item->id, 'result_value' => '6.4', 'is_critical' => true, 'status' => 'resulted']);
    }

    private function dialysisContext(): array
    {
        $patient = Patient::query()->create(['unit_id' => $this->unitId, 'registration_number' => 'TDMS-1', 'full_name' => 'Paciente TDMS', 'gender' => 'female', 'status' => 'active', 'active' => true]);
        $sector = DialysisSector::query()->create(['unit_id' => $this->unitId, 'name' => 'Setor TDMS', 'code' => 'ST-TDMS', 'sector_type' => DialysisSectorType::Treatment->value, 'active' => true]);
        $room = DialysisRoom::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'name' => 'Sala TDMS', 'code' => 'SL-TDMS', 'room_type' => DialysisRoomType::Hemodialysis->value, 'status' => DialysisRoomStatus::Operational->value, 'active' => true]);
        $station = DialysisStation::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'name' => 'Poltrona TDMS', 'code' => 'PT-TDMS', 'station_number' => 1, 'station_type' => DialysisStationType::Chair->value, 'status' => DialysisStationStatus::Occupied->value, 'active' => true, 'available' => false]);
        $machine = DialysisMachine::query()->create(['unit_id' => $this->unitId, 'sector_id' => $sector->id, 'room_id' => $room->id, 'station_id' => $station->id, 'code' => 'MQ-TDMS', 'manufacturer' => 'Fresenius', 'model' => '5008', 'serial_number' => 'TDMS-5008', 'status' => DialysisMachineStatus::InUse->value, 'active' => true, 'available' => false, 'supports_tdms' => true]);
        $session = HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'sector_id' => $sector->id, 'room_id' => $room->id, 'station_id' => $station->id, 'machine_id' => $machine->id, 'session_number' => 'HD-TDMS-1', 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value, 'started_at' => now()->subMinutes(30)]);

        return [$patient, $machine, $session];
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['role' => $role, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $r = Role::query()->where('name', $role)->firstOrFail();
        $u->syncRoles([$r->name]);

        return $u;
    }
}
