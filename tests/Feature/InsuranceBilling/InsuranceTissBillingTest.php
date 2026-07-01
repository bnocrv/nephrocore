<?php

namespace Tests\Feature\InsuranceBilling;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Billing\Enums\CoverageType;
use App\Modules\Billing\Enums\InsurancePlanCategory;
use App\Modules\Billing\Enums\InsuranceProviderType;
use App\Modules\Billing\Enums\PatientInsuranceStatus;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossType;
use App\Modules\InsuranceBilling\Enums\TissGuideType;
use App\Modules\InsuranceBilling\Models\TissVersion;
use App\Modules\InsuranceBilling\Services\InsuranceBillingBatchService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingDashboardService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingExportService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingGlossService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingGuideItemService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingGuideService;
use App\Modules\InsuranceBilling\Services\InsuranceGlossAppealService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InsuranceTissBillingTest extends TestCase
{
    use DatabaseTransactions;

    private int $unit;

    private User $actor;

    private Patient $patient;

    private InsuranceProvider $provider;

    private InsurancePlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unit = DB::table('units')->insertGetId(['name' => 'Unidade TISS', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unit]);
        $this->actor = $this->user('billing');
        $this->patient = Patient::query()->create(['unit_id' => $this->unit, 'registration_number' => 'TISS-1', 'full_name' => 'Paciente TISS', 'cpf' => '88888888881', 'birth_date' => '1980-01-01', 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true]);
        $this->provider = InsuranceProvider::query()->create(['unit_id' => $this->unit, 'legal_name' => 'Operadora TISS', 'type' => InsuranceProviderType::Insurance->value, 'supports_tiss' => true, 'active' => true]);
        $this->plan = InsurancePlan::query()->create(['unit_id' => $this->unit, 'insurance_provider_id' => $this->provider->id, 'name' => 'Plano TISS', 'category' => InsurancePlanCategory::Individual->value, 'coverage_type' => CoverageType::Outpatient->value, 'active' => true]);
        PatientInsurance::query()->create(['unit_id' => $this->unit, 'patient_id' => $this->patient->id, 'insurance_provider_id' => $this->provider->id, 'insurance_plan_id' => $this->plan->id, 'membership_number' => 'MAT-1', 'status' => PatientInsuranceStatus::Active->value, 'active' => true, 'is_primary' => true]);
    }

    public function test_batch_guide_xml_gloss_appeal_dashboard_and_audit(): void
    {
        Storage::fake('local');
        $v = TissVersion::query()->create(['code' => 'INTERNAL-1', 'active' => true]);
        $b = app(InsuranceBillingBatchService::class)->create(['insurance_provider_id' => $this->provider->id, 'insurance_plan_id' => $this->plan->id, 'tiss_version_id' => $v->id, 'competence_month' => now()->month, 'competence_year' => now()->year], $this->actor);
        $g = app(InsuranceBillingGuideService::class)->create(['batch_id' => $b->id, 'patient_id' => $this->patient->id, 'insurance_provider_id' => $this->provider->id, 'insurance_plan_id' => $this->plan->id, 'guide_type' => TissGuideType::SpSadt->value], $this->actor);
        app(InsuranceBillingGuideItemService::class)->add($g, ['procedure_code' => 'PROC-1', 'procedure_name' => 'Procedimento', 'quantity' => 2, 'unit_amount' => 100], $this->actor);
        app(InsuranceBillingBatchService::class)->validate($b->refresh());
        $e = app(InsuranceBillingExportService::class)->xml($b->refresh(), $this->actor);
        Storage::disk('local')->assertExists($e->file_path);
        $this->assertNotEmpty($e->checksum);
        $x = app(InsuranceBillingGlossService::class)->create($g->refresh(), 50, 'Glosa exemplo', $this->actor, InsuranceGlossType::Value);
        $a = app(InsuranceGlossAppealService::class)->create($x, 'Recurso documentado', $this->actor);
        $this->assertSame('draft', $a->status->value);
        $this->assertSame(1, app(InsuranceBillingDashboardService::class)->metrics($this->unit)['pending_appeals']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'insurance_billing.xml_generated']);
        $this->actingAs($this->actor)->withSession(['current_unit_id' => $this->unit])->get(route('insurance-billing.dashboard'))->assertOk();
    }

    public function test_required_authorization_blocks_validation(): void
    {
        $this->plan->update(['requires_authorization' => true]);
        $g = app(InsuranceBillingGuideService::class)->create(['patient_id' => $this->patient->id, 'insurance_provider_id' => $this->provider->id, 'insurance_plan_id' => $this->plan->id, 'guide_type' => 'sp_sadt'], $this->actor);
        app(InsuranceBillingGuideItemService::class)->add($g, ['procedure_code' => 'P', 'procedure_name' => 'P', 'quantity' => 1, 'unit_amount' => 1], $this->actor);
        $this->expectException(ValidationException::class);
        app(InsuranceBillingGuideService::class)->validate($g->refresh());
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['role' => $role, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $r = Role::query()->where('name', $role)->firstOrFail();
        $u->syncRoles([$r->name]);

        return $u;
    }
}
