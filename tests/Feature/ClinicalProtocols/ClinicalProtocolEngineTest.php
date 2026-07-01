<?php

namespace Tests\Feature\ClinicalProtocols;

use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\ClinicalProtocols\Services\ClinicalProtocolEngineService;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Database\Seeders\ClinicalProtocolSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClinicalProtocolEngineTest extends TestCase
{
    use DatabaseTransactions;

    public function test_engine_triggers_recommendation_task_and_audit_without_changing_prescription(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(ClinicalProtocolSeeder::class);
        $unitId = DB::table('units')->insertGetId($this->unitData('Protocolos Engine'));
        $patient = $this->patient($unitId);
        $session = $this->hdSession($patient);

        $indicator = DialysisSessionIndicator::query()->create([
            'unit_id' => $unitId,
            'patient_id' => $patient->id,
            'session_id' => $session->id,
            'calculated_at' => now(),
            'calculated_by' => 'test',
            'data_source' => 'test',
            'ktv_daugirdas' => 0.9,
            'ktv_target' => 1.2,
            'urr_percent' => 52,
            'overall_adequacy_status' => 'inadequate',
        ]);

        $executions = app(ClinicalProtocolEngineService::class)->evaluateIndicators($indicator);

        $this->assertTrue($executions->contains(fn (ClinicalProtocolExecution $execution) => $execution->protocol->code === 'KTV_INADEQUADO'));
        $this->assertDatabaseHas('clinical_protocol_executions', ['patient_id' => $patient->id, 'status' => ClinicalProtocolExecutionStatus::PendingApproval->value]);
        $this->assertDatabaseHas('clinical_protocol_tasks', ['task_type' => 'medical_review', 'status' => 'open']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'clinical_protocols.protocol_triggered']);
        $this->assertDatabaseMissing('dialysis_prescriptions', ['patient_id' => $patient->id]);
    }

    private function patient(int $unitId): Patient
    {
        return Patient::query()->create(['unit_id' => $unitId, 'full_name' => 'Paciente Protocolo', 'registration_number' => 'CP-'.uniqid(), 'birth_date' => now()->subYears(54), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
    }

    private function hdSession(Patient $patient): HemodialysisSession
    {
        return HemodialysisSession::query()->create([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'session_number' => 'CP-HD-'.uniqid(),
            'session_date' => today(),
            'shift' => HemodialysisSessionShift::Morning->value,
            'status' => HemodialysisSessionStatus::Completed->value,
            'session_type' => HemodialysisSessionType::Routine->value,
            'started_at' => now()->subHours(4),
            'ended_at' => now(),
        ]);
    }

    private function unitData(string $name): array
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'uuid')) {
            $data['uuid'] = (string) Str::uuid();
        }
        if (Schema::hasColumn('units', 'code')) {
            $data['code'] = 'U'.random_int(1000, 9999);
        }
        if (Schema::hasColumn('units', 'document')) {
            $data['document'] = (string) random_int(10000000000000, 99999999999999);
        }
        if (Schema::hasColumn('units', 'organization_id')) {
            $data['organization_id'] = DB::table('organizations')->insertGetId(['uuid' => (string) Str::uuid(), 'legal_name' => $name, 'trade_name' => $name, 'document' => (string) random_int(10000000000000, 99999999999999), 'created_at' => now(), 'updated_at' => now()]);
        }
        if (Schema::hasColumn('units', 'clinic_id')) {
            $data['clinic_id'] = DB::table('clinics')->insertGetId(['uuid' => (string) Str::uuid(), 'organization_id' => $data['organization_id'], 'legal_name' => $name, 'trade_name' => $name, 'document' => (string) random_int(10000000000000, 99999999999999), 'created_at' => now(), 'updated_at' => now()]);
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return $data;
    }
}
