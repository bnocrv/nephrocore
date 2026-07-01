<?php

namespace Tests\Feature\Financial;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Financial\Enums\FinancialAccountType;
use App\Modules\Financial\Enums\FinancialCategoryType;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialCategory;
use App\Modules\Financial\Models\FinancialCostCenter;
use App\Modules\Financial\Models\FinancialKpiSnapshot;
use App\Modules\Financial\Models\FinancialReportRun;
use App\Modules\Financial\Services\FinancialKpiSnapshotService;
use App\Modules\Financial\Services\FinancialReportRunService;
use App\Modules\Financial\Services\FinancialStrategicDashboardService;
use App\Modules\Financial\Services\FinancialTransactionService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinancialStrategicReportsTest extends TestCase
{
    use DatabaseTransactions;

    private User $manager;

    private int $unitId;

    private FinancialAccount $account;

    private FinancialCategory $revenue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        Storage::fake('local');
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade BI', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->manager = $this->user('financial_manager');
        $this->account = FinancialAccount::query()->create(['unit_id' => $this->unitId, 'account_name' => 'Caixa BI', 'account_type' => FinancialAccountType::Cash->value, 'balance' => 0, 'active' => true]);
        $center = FinancialCostCenter::query()->create(['unit_id' => $this->unitId, 'name' => 'HD', 'code' => 'HD-BI', 'active' => true]);
        $this->revenue = FinancialCategory::query()->create(['unit_id' => $this->unitId, 'name' => 'Receita BI', 'code' => 'REC-BI', 'category_type' => FinancialCategoryType::Revenue->value, 'active' => true]);
        $tx = app(FinancialTransactionService::class)->create(['unit_id' => $this->unitId, 'financial_account_id' => $this->account->id, 'cost_center_id' => $center->id, 'category_id' => $this->revenue->id, 'transaction_type' => FinancialTransactionType::Receivable->value, 'due_date' => today(), 'amount' => 1800, 'description' => 'Receita estratégica'], $this->manager);
        app(FinancialTransactionService::class)->receive($tx, $this->manager);
    }

    public function test_create_template_generate_reports_snapshot_download_audit_dashboard_and_command(): void
    {
        $this->actingAs($this->manager)->withSession(['current_unit_id' => $this->unitId])->post(route('financial.reports.templates.store'), ['name' => 'DRE executiva', 'code' => 'DRE-EXEC', 'report_type' => 'dre_advanced'])->assertRedirect();
        $service = app(FinancialReportRunService::class);
        foreach ([FinancialReportType::DreAdvanced, FinancialReportType::CashFlowProjected, FinancialReportType::CostBySession, FinancialReportType::GlossImpact] as $type) {
            $run = $service->generate($type, ['unit_id' => $this->unitId, 'month' => now()->month, 'year' => now()->year, 'format' => 'csv'], $this->manager);
        }$this->assertSame(4, FinancialReportRun::query()->where('unit_id', $this->unitId)->count());
        Storage::disk('local')->assertExists($run->file_path);
        $this->actingAs($this->manager)->withSession(['current_unit_id' => $this->unitId])->get(route('financial.reports.runs.download', $run))->assertOk();
        $snapshots = app(FinancialKpiSnapshotService::class)->generate($this->unitId, today(), $this->manager);
        $this->assertCount(13, $snapshots);
        $this->assertDatabaseHas('audit_logs', ['event' => 'financial_report.generated']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'financial_report.downloaded']);
        $this->assertNotEmpty(app(FinancialStrategicDashboardService::class)->metrics($this->unitId)['kpis']);
        $this->artisan('financial:generate-kpi-snapshots', ['--unit' => $this->unitId])->assertSuccessful();
        $this->assertSame(13, FinancialKpiSnapshot::query()->where('unit_id', $this->unitId)->count());
    }

    public function test_download_respects_unit_and_operator_has_no_strategic_access(): void
    {
        $run = app(FinancialReportRunService::class)->generate(FinancialReportType::DreAdvanced, ['unit_id' => $this->unitId, 'format' => 'html'], $this->manager);
        $other = DB::table('units')->insertGetId(['name' => 'Outra BI', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->manager)->withSession(['current_unit_id' => $other])->get(route('financial.reports.runs.download', $run))->assertForbidden();
        $this->actingAs($this->user('operator'))->withSession(['current_unit_id' => $this->unitId])->get(route('financial.strategic-dashboard'))->assertForbidden();
    }

    private function user(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }
}
