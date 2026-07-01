<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionStatus;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Enums\RiskSeverity;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\ClinicalAlertService;
use App\Modules\Clinical\Services\PatientAllergyService;
use App\Modules\Clinical\Services\PatientClinicalConditionService;
use App\Modules\Clinical\Services\PatientRiskFactorService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClinicalConditionsManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SecuritySeeder::class);
        $this->doctor = $this->userWithRole('doctor');
        $unitId = DB::table('units')->insertGetId([
            'name' => 'Unidade Teste',
            'legal_name' => 'Unidade Teste LTDA',
            'tax_id' => '99999999000199',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('unit_user')->insertOrIgnore([
            'user_id' => $this->doctor->id,
            'unit_id' => $unitId,
            'role_context' => 'doctor',
            'is_default' => true,
            'active' => true,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session(['current_unit_id' => $unitId]);

        $this->patient = Patient::query()->create([
            'uuid' => (string) Str::uuid(),
            'unit_id' => $unitId,
            'registration_number' => 'TEST-CLIN-001',
            'medical_record_number' => 'TEST-CLIN-001',
            'full_name' => 'Paciente Perfil Clinico',
            'name' => 'Paciente Perfil Clinico',
            'birth_date' => now()->subYears(55)->toDateString(),
            'gender' => 'male',
            'status' => 'active',
            'active' => true,
            'is_active' => true,
        ]);
    }

    public function test_creates_and_resolves_clinical_condition_with_timeline_and_audit(): void
    {
        $condition = app(PatientClinicalConditionService::class)->create($this->patient, [
            'condition_type' => ClinicalConditionType::ChronicKidneyDisease->value,
            'name' => 'Doença renal crônica',
            'cid10_code' => 'N18',
            'status' => ClinicalConditionStatus::Active->value,
            'severity' => ClinicalConditionSeverity::Critical->value,
            'is_chronic' => true,
            'requires_alert' => true,
        ], $this->doctor);

        $this->assertDatabaseHas('patient_clinical_conditions', ['id' => $condition->id, 'requires_alert' => true]);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'source_id' => $condition->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'clinical_conditions.created', 'auditable_id' => $condition->id]);

        app(PatientClinicalConditionService::class)->resolve($condition, $this->doctor);

        $this->assertSame(ClinicalConditionStatus::Resolved->value, $condition->fresh()->status);
        $this->assertFalse($this->patient->activeClinicalConditions()->whereKey($condition->id)->exists());
    }

    public function test_anaphylactic_allergy_generates_critical_alert(): void
    {
        $allergy = app(PatientAllergyService::class)->create($this->patient, [
            'allergy_type' => AllergyType::Medication->value,
            'allergen' => 'Penicilina',
            'severity' => AllergySeverity::Anaphylactic->value,
            'confirmed' => true,
        ], $this->doctor);

        $this->assertTrue($allergy->fresh()->requires_alert);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'severity' => 'critical']);
        $this->assertTrue(app(ClinicalAlertService::class)->forPatient($this->patient)->contains(fn (array $alert): bool => $alert['kind'] === 'allergy' && $alert['severity'] === 'critical'));
    }

    public function test_isolation_and_elevated_risk_impact_summary_and_dashboard_sources(): void
    {
        app(PatientClinicalConditionService::class)->create($this->patient, [
            'condition_type' => ClinicalConditionType::Infectious->value,
            'name' => 'Condição infecciosa em precaução',
            'status' => ClinicalConditionStatus::Active->value,
            'severity' => ClinicalConditionSeverity::Severe->value,
            'is_contagious' => true,
            'requires_isolation' => true,
        ], $this->doctor);

        app(PatientRiskFactorService::class)->create($this->patient, [
            'risk_factor_type' => RiskFactorType::CardiovascularRisk->value,
            'title' => 'Risco cardiovascular elevado',
            'severity' => RiskSeverity::High->value,
        ], $this->doctor);

        $alerts = app(ClinicalAlertService::class);

        $this->assertSame(1, $alerts->isolationPatientCount());
        $this->assertSame(1, $alerts->elevatedRiskCount());
        $this->assertTrue(PatientTimelineEvent::query()->where('title', 'Isolamento clínico ativado')->exists());
    }

    public function test_rbac_and_multiunit_are_respected_on_routes(): void
    {
        $auditor = $this->userWithRole('auditor');
        $otherUnitId = DB::table('units')->insertGetId([
            'name' => 'Outra Unidade',
            'legal_name' => 'Outra Unidade LTDA',
            'tax_id' => '99999999000198',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherPatient = Patient::query()->create([
            'uuid' => (string) Str::uuid(),
            'unit_id' => $otherUnitId,
            'registration_number' => 'TEST-CLIN-002',
            'medical_record_number' => 'TEST-CLIN-002',
            'full_name' => 'Paciente Outra Unidade',
            'name' => 'Paciente Outra Unidade',
            'status' => 'active',
            'active' => true,
            'is_active' => true,
        ]);

        $this->actingAs($auditor)->get(route('clinical.patients.conditions.index', $this->patient))->assertOk();
        $this->actingAs($auditor)->post(route('clinical.patients.conditions.store', $this->patient), [
            'condition_type' => ClinicalConditionType::Hypertension->value,
            'name' => 'HAS',
        ])->assertForbidden();
        $this->actingAs($this->doctor)->get(route('clinical.patients.conditions.index', $otherPatient))->assertForbidden();
        $this->actingAs($this->doctor)->get(route('clinical.patients.conditions.index', $this->patient))->assertOk();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);

        return $user;
    }
}
