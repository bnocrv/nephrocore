<?php

namespace Tests\Feature\Financial;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Financial\Enums\FinancialAccountType;
use App\Modules\Financial\Enums\FinancialCategoryType;
use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialCashFlow;
use App\Modules\Financial\Models\FinancialCategory;
use App\Modules\Financial\Models\FinancialCostCenter;
use App\Modules\Financial\Models\FinancialDreSnapshot;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\Financial\Services\FinancialClosingService;
use App\Modules\Financial\Services\FinancialDreService;
use App\Modules\Financial\Services\FinancialTransactionService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinancialEnterpriseTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $manager;

    private FinancialAccount $account;

    private FinancialCostCenter $center;

    private FinancialCategory $revenue;

    private FinancialCategory $expense;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Financeira', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->manager = $this->user('financial_manager');
        $this->account = FinancialAccount::query()->create(['unit_id' => $this->unitId, 'account_name' => 'Caixa teste', 'account_type' => FinancialAccountType::Cash->value, 'balance' => 0, 'active' => true]);
        $this->center = FinancialCostCenter::query()->create(['unit_id' => $this->unitId, 'name' => 'Centro HD', 'code' => 'HD-T', 'active' => true]);
        $this->revenue = FinancialCategory::query()->create(['unit_id' => $this->unitId, 'name' => 'Receita', 'code' => 'REC-T', 'category_type' => FinancialCategoryType::Revenue->value, 'active' => true]);
        $this->expense = FinancialCategory::query()->create(['unit_id' => $this->unitId, 'name' => 'Insumos', 'code' => 'INS-T', 'category_type' => FinancialCategoryType::Supply->value, 'active' => true]);
    }

    public function test_create_pay_receive_cash_flow_balance_audit_and_dashboard(): void
    {
        $service = app(FinancialTransactionService::class);
        $receivable = $service->create($this->payload(FinancialTransactionType::Receivable, $this->revenue, 1000), $this->manager);
        $service->receive($receivable, $this->manager);
        $payable = $service->create($this->payload(FinancialTransactionType::Payable, $this->expense, 300), $this->manager);
        $service->pay($payable, $this->manager);
        $this->assertSame('700.00', (string) $this->account->refresh()->balance);
        $this->assertSame(2, FinancialCashFlow::query()->where('financial_account_id', $this->account->id)->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'financial.receipt_done']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'financial.payment_done']);
        $this->actingAs($this->manager)->withSession(['current_unit_id' => $this->unitId])->get(route('financial.dashboard'))->assertOk()->assertSee('Financeiro enterprise');
    }

    public function test_cancel_dre_closing_rbac_and_multiunit(): void
    {
        $service = app(FinancialTransactionService::class);
        $tx = $service->create($this->payload(FinancialTransactionType::Payable, $this->expense, 120), $this->manager);
        $service->cancel($tx, $this->manager, 'duplicado');
        $this->assertSame('cancelled', $tx->refresh()->status->value);
        $this->expectException(ValidationException::class);
        $service->pay($tx, $this->manager);
    }

    public function test_dre_and_closing_snapshot(): void
    {
        $service = app(FinancialTransactionService::class);
        $r = $service->create($this->payload(FinancialTransactionType::Receivable, $this->revenue, 2000), $this->manager);
        $service->receive($r, $this->manager);
        $p = $service->create($this->payload(FinancialTransactionType::Payable, $this->expense, 500), $this->manager);
        $service->pay($p, $this->manager);
        $snapshot = app(FinancialDreService::class)->generate((int) now()->month, (int) now()->year, $this->unitId, $this->manager);
        $this->assertSame('1500.00', (string) $snapshot->net_profit);
        $closed = app(FinancialClosingService::class)->monthly((int) now()->month, (int) now()->year, $this->unitId, $this->manager);
        $this->assertTrue((bool) ($closed->metadata['closed'] ?? false));
        $auditor = $this->user('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('financial.dre.index'))->assertOk();
        $operator = $this->user('operator');
        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])->post(route('financial.dre.generate'))->assertForbidden();
        $other = DB::table('units')->insertGetId(['name' => 'Outra', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        FinancialDreSnapshot::query()->create(['unit_id' => $other, 'reference_month' => 1, 'reference_year' => 2026, 'generated_at' => now(), 'net_profit' => 999, 'generated_by' => $this->manager->id]);
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('financial.dre.index'))->assertDontSee('999');
    }

    public function test_financial_lists_are_isolated_by_current_unit(): void
    {
        $other = DB::table('units')->insertGetId(['name' => 'Outra Financeira', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $otherAccount = FinancialAccount::query()->create(['unit_id' => $other, 'account_name' => 'Caixa Outra Unidade', 'account_type' => FinancialAccountType::Cash->value, 'balance' => 0, 'active' => true]);
        FinancialTransaction::query()->create(array_merge($this->payload(FinancialTransactionType::Receivable, $this->revenue, 999), [
            'unit_id' => $other,
            'financial_account_id' => $otherAccount->id,
            'description' => 'Receita outra unidade',
            'status' => FinancialTransactionStatus::Pending->value,
        ]));
        FinancialAccount::query()->create(['unit_id' => null, 'account_name' => 'Conta global inativa', 'account_type' => FinancialAccountType::Cash->value, 'balance' => 0, 'active' => false]);

        $this->actingAs($this->manager)
            ->withSession(['current_unit_id' => $this->unitId])
            ->get(route('financial.transactions.index'))
            ->assertOk()
            ->assertDontSee('Receita outra unidade');

        $this->actingAs($this->manager)
            ->withSession(['current_unit_id' => $this->unitId])
            ->get(route('financial.transactions.create'))
            ->assertOk()
            ->assertSee('Caixa teste')
            ->assertDontSee('Caixa Outra Unidade')
            ->assertDontSee('Conta global inativa');
    }

    private function payload(FinancialTransactionType $type, FinancialCategory $category, float $amount): array
    {
        return ['unit_id' => $this->unitId, 'financial_account_id' => $this->account->id, 'cost_center_id' => $this->center->id, 'category_id' => $category->id, 'transaction_type' => $type->value, 'due_date' => today(), 'amount' => $amount, 'description' => $type->label().' teste'];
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
