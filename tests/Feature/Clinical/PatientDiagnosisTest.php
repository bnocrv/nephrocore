<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\DiagnosisChronicity;
use App\Modules\Clinical\Enums\DiagnosisSeverity;
use App\Modules\Clinical\Enums\DiagnosisStatus;
use App\Modules\Clinical\Enums\DiagnosisType;
use App\Modules\Clinical\Models\DiagnosticCodeReference;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDiagnosis;
use App\Modules\Clinical\Services\PatientDiagnosisService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\DiagnosticCodeReferenceSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PatientDiagnosisTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;

    private Patient $patient;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->seed(DiagnosticCodeReferenceSeeder::class);
        $this->doctor = $this->userWithRole('doctor');
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade DX', 'legal_name' => 'Unidade DX LTDA', 'tax_id' => '97979797000177', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('unit_user')->insertOrIgnore(['user_id' => $this->doctor->id, 'unit_id' => $this->unitId, 'role_context' => 'doctor', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unitId]);
        $this->patient = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'DX-001', 'medical_record_number' => 'DX-001', 'full_name' => 'Paciente Diagnóstico', 'name' => 'Paciente Diagnóstico', 'gender' => 'female', 'status' => 'active', 'active' => true, 'is_active' => true]);
    }

    public function test_search_create_set_primary_confirm_and_integrate_with_record_timeline_and_audit(): void
    {
        $reference = DiagnosticCodeReference::query()->where('code_system', 'cid10')->where('code', 'N18.5')->firstOrFail();

        $this->actingAs($this->doctor)
            ->getJson(route('clinical.diagnostic-codes.search', ['q' => 'N18']))
            ->assertOk()
            ->assertJsonFragment(['code' => 'N18.5']);

        $diagnosis = app(PatientDiagnosisService::class)->create($this->patient, [
            'diagnostic_code_reference_id' => $reference->id,
            'diagnosis_type' => DiagnosisType::NephrologyBase->value,
            'status' => DiagnosisStatus::Suspected->value,
            'severity' => DiagnosisSeverity::Critical->value,
            'chronicity' => DiagnosisChronicity::Chronic->value,
            'is_main_nephrology_diagnosis' => true,
        ], $this->doctor);

        app(PatientDiagnosisService::class)->setPrimary($diagnosis, $this->doctor);
        app(PatientDiagnosisService::class)->confirm($diagnosis->fresh(), $this->doctor);

        $fresh = $diagnosis->fresh();
        $this->assertTrue($fresh->is_primary);
        $this->assertSame(DiagnosisStatus::Confirmed->value, $fresh->status);
        $this->assertNotNull($fresh->confirmed_at);
        $this->assertNotNull($fresh->medical_record_id);
        $this->assertTrue($fresh->requires_alert);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Diagnóstico confirmado']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Diagnóstico crítico registrado']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'diagnoses.confirmed', 'auditable_id' => $fresh->id]);
    }

    public function test_rules_block_ruled_out_primary_and_allow_rule_out_resolve(): void
    {
        $service = app(PatientDiagnosisService::class);
        $primary = $service->create($this->patient, ['diagnosis_name' => 'Hipertensão essencial', 'diagnosis_type' => DiagnosisType::Main->value, 'status' => DiagnosisStatus::Confirmed->value, 'is_primary' => true], $this->doctor);
        $secondary = $service->create($this->patient, ['diagnosis_name' => 'Hipótese diferencial', 'diagnosis_type' => DiagnosisType::Hypothesis->value, 'status' => DiagnosisStatus::Suspected->value], $this->doctor);

        try {
            $service->create($this->patient, ['diagnosis_name' => 'Principal duplicado', 'diagnosis_type' => DiagnosisType::Main->value, 'status' => DiagnosisStatus::Suspected->value, 'is_primary' => true], $this->doctor);
            $this->fail('Should not allow duplicate active primary diagnosis on create.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $service->ruleOut($secondary, $this->doctor);
        $this->assertSame(DiagnosisStatus::RuledOut->value, $secondary->fresh()->status);
        $this->assertFalse($secondary->fresh()->is_primary);

        $service->resolve($primary, $this->doctor);
        $this->assertSame(DiagnosisStatus::Resolved->value, $primary->fresh()->status);
        $this->assertFalse($primary->fresh()->is_primary);
        $this->assertSame(0, $this->patient->activeDiagnoses()->count());
    }

    public function test_rbac_multiunit_dashboard_and_locked_record(): void
    {
        $nurse = $this->userWithRole('nurse');
        DB::table('unit_user')->insertOrIgnore(['user_id' => $nurse->id, 'unit_id' => $this->unitId, 'role_context' => 'nurse', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($nurse)->post(route('clinical.patients.diagnoses.store', $this->patient), [
            'diagnosis_name' => 'Tentativa',
            'diagnosis_type' => DiagnosisType::Secondary->value,
            'status' => DiagnosisStatus::Suspected->value,
        ])->assertForbidden();

        PatientDiagnosis::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'diagnosis_name' => 'Diagnóstico dashboard', 'diagnosis_type' => DiagnosisType::Hypothesis->value, 'status' => DiagnosisStatus::Suspected->value, 'severity' => DiagnosisSeverity::Critical->value, 'requires_alert' => true, 'created_by' => $this->doctor->id, 'updated_by' => $this->doctor->id]);
        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->doctor)->keyBy('key');
        $this->assertSame('1', $metrics['diagnosis_critical_patients']['value']);
        $this->assertSame('1', $metrics['diagnosis_pending_hypotheses']['value']);

        $other = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'DX-LOCK', 'medical_record_number' => 'DX-LOCK', 'full_name' => 'Paciente Bloqueado DX', 'name' => 'Paciente Bloqueado DX', 'status' => 'active', 'active' => true, 'is_active' => true]);
        ElectronicMedicalRecord::query()->create(['unit_id' => $this->unitId, 'patient_id' => $other->id, 'record_number' => 'DX-LOCK', 'status' => 'closed', 'opened_at' => now()->subDay(), 'closed_at' => now()]);

        $this->expectException(ValidationException::class);
        app(PatientDiagnosisService::class)->create($other, ['diagnosis_name' => 'Bloqueado', 'diagnosis_type' => DiagnosisType::Secondary->value, 'status' => DiagnosisStatus::Suspected->value], $this->doctor);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);

        return $user;
    }
}
