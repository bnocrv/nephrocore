<?php

namespace Tests\Feature\Billing;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Billing\Services\CoverageValidationService;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientRegistrationService;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InsuranceManagementTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Convênios', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_billing_user_creates_provider_plan_and_patient_insurance(): void
    {
        $billing = $this->userWithRole('billing');
        $patient = $this->patient();

        $this->actingAs($billing)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('billing.insurance-providers.store'), $this->providerPayload())
            ->assertRedirect();

        $provider = InsuranceProvider::query()->where('legal_name', 'Unimed Teste')->firstOrFail();

        $this->actingAs($billing)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('billing.insurance-plans.store'), $this->planPayload($provider))
            ->assertRedirect();

        $plan = InsurancePlan::query()->where('name', 'Plano HD Teste')->firstOrFail();

        $this->actingAs($billing)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('billing.patient-insurances.store'), $this->patientInsurancePayload($patient, $provider, $plan))
            ->assertRedirect();

        $this->assertDatabaseHas('patient_insurances', ['patient_id' => $patient->id, 'is_primary' => true]);
        $this->assertTrue(AuditLog::query()->where('event', 'insurance.patient_linked')->exists());
    }

    public function test_only_one_primary_insurance_per_patient(): void
    {
        $billing = $this->userWithRole('billing');
        $patient = $this->patient();
        [$provider, $plan] = $this->providerAndPlan();
        $first = PatientInsurance::query()->create($this->patientInsurancePayload($patient, $provider, $plan, ['membership_number' => 'A1', 'is_primary' => true]));
        $second = PatientInsurance::query()->create($this->patientInsurancePayload($patient, $provider, $plan, ['membership_number' => 'A2', 'is_primary' => false]));

        $this->actingAs($billing)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('billing.patient-insurances.set-primary', $second))
            ->assertRedirect();

        $this->assertFalse($first->refresh()->is_primary);
        $this->assertTrue($second->refresh()->is_primary);
    }

    public function test_coverage_validation_and_dashboard_metrics(): void
    {
        $billing = $this->userWithRole('billing');
        $patient = $this->patient();
        [$provider, $plan] = $this->providerAndPlan();
        $insurance = PatientInsurance::query()->create($this->patientInsurancePayload($patient, $provider, $plan));

        $coverage = app(CoverageValidationService::class)->validateEligibility($insurance);
        $this->assertTrue($coverage['eligible']);
        $this->assertTrue($coverage['dialysis_coverage']);

        $this->actingAs($billing)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Pacientes com convênio')
            ->assertSee('Operadoras ativas');
    }

    public function test_rbac_blocks_user_without_permission_and_operator_can_create_link(): void
    {
        $inventory = $this->userWithRole('inventory_manager');
        $operator = $this->userWithRole('operator');
        $patient = $this->patient();
        [$provider, $plan] = $this->providerAndPlan();

        $this->actingAs($inventory)->get(route('billing.insurance-providers.index'))->assertForbidden();

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('billing.patient-insurances.store'), $this->patientInsurancePayload($patient, $provider, $plan, ['membership_number' => 'OP-1']))
            ->assertRedirect();
    }

    public function test_patient_screen_shows_insurance_section(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        [$provider, $plan] = $this->providerAndPlan();
        PatientInsurance::query()->create($this->patientInsurancePayload($patient, $provider, $plan));

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.show', $patient))
            ->assertOk()
            ->assertSee('Convênios e Cobertura')
            ->assertSee('Plano HD Teste');
    }

    private function providerPayload(array $overrides = []): array
    {
        return array_merge(['legal_name' => 'Unimed Teste', 'trade_name' => 'Unimed', 'type' => 'insurance', 'ans_code' => '123456', 'supports_tiss' => true, 'supports_authorization' => true, 'requires_guide' => true, 'active' => true], $overrides);
    }

    private function planPayload(InsuranceProvider $provider, array $overrides = []): array
    {
        return array_merge(['insurance_provider_id' => $provider->id, 'name' => 'Plano HD Teste', 'category' => 'corporate', 'coverage_type' => 'dialysis', 'requires_authorization' => true, 'emergency_coverage' => true, 'dialysis_coverage' => true, 'active' => true], $overrides);
    }

    private function patientInsurancePayload(Patient $patient, InsuranceProvider $provider, InsurancePlan $plan, array $overrides = []): array
    {
        return array_merge(['patient_id' => $patient->id, 'insurance_provider_id' => $provider->id, 'insurance_plan_id' => $plan->id, 'unit_id' => $this->unitId, 'membership_number' => 'MAT-123', 'card_number' => 'CARD-123', 'relationship_type' => 'holder', 'valid_from' => now()->subMonth()->toDateString(), 'valid_until' => now()->addYear()->toDateString(), 'status' => 'active', 'is_primary' => true, 'active' => true], $overrides);
    }

    private function providerAndPlan(): array
    {
        $provider = InsuranceProvider::query()->create($this->providerPayload(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'unit_id' => $this->unitId]));
        $plan = InsurancePlan::query()->create($this->planPayload($provider, ['uuid' => (string) \Illuminate\Support\Str::uuid(), 'unit_id' => $this->unitId]));
        return [$provider, $plan];
    }

    private function patient(): Patient
    {
        $registration = app(PatientRegistrationService::class)->generate($this->unitId);
        return Patient::query()->create(['unit_id' => $this->unitId, 'registration_number' => $registration, 'medical_record_number' => $registration, 'full_name' => 'Paciente Convênio', 'name' => 'Paciente Convênio', 'birth_date' => '1980-01-01', 'gender' => 'female', 'status' => 'active', 'active' => true]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);
        return $user->refresh();
    }
}
