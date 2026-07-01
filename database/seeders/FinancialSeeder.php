<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Financial\Enums\FinancialAccountType;
use App\Modules\Financial\Enums\FinancialCategoryType;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialCategory;
use App\Modules\Financial\Models\FinancialCostCenter;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\Financial\Services\FinancialDreService;
use App\Modules\Financial\Services\FinancialTransactionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FinancialSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()->first();
        $unitId = DB::table('units')->value('id');
        if (! $actor || ! $unitId) {
            return;
        }$admin = FinancialCostCenter::query()->firstOrCreate(['unit_id' => $unitId, 'code' => 'ADM'], ['name' => 'Administração', 'description' => 'Centro administrativo', 'active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $hd = FinancialCostCenter::query()->firstOrCreate(['unit_id' => $unitId, 'code' => 'HD'], ['name' => 'Operação HD', 'description' => 'Custo assistencial de hemodiálise', 'active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $revenue = FinancialCategory::query()->firstOrCreate(['unit_id' => $unitId, 'code' => 'REC-OPER'], ['name' => 'Receita operacional', 'category_type' => FinancialCategoryType::Revenue->value, 'active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $supply = FinancialCategory::query()->firstOrCreate(['unit_id' => $unitId, 'code' => 'DESP-INS'], ['name' => 'Insumos clínicos', 'category_type' => FinancialCategoryType::Supply->value, 'active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $tax = FinancialCategory::query()->firstOrCreate(['unit_id' => $unitId, 'code' => 'IMP'], ['name' => 'Impostos', 'category_type' => FinancialCategoryType::Tax->value, 'active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $account = FinancialAccount::query()->firstOrCreate(['unit_id' => $unitId, 'account_name' => 'Conta operacional'], ['account_type' => FinancialAccountType::Checking->value, 'bank_name' => 'Banco Demo', 'balance' => 0, 'active' => true, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $service = app(FinancialTransactionService::class);
        if (! FinancialTransaction::query()->where('document_number', 'FIN-DEMO-REC')->exists()) {
            $rec = $service->create(['unit_id' => $unitId, 'financial_account_id' => $account->id, 'cost_center_id' => $admin->id, 'category_id' => $revenue->id, 'transaction_type' => FinancialTransactionType::Receivable->value, 'document_number' => 'FIN-DEMO-REC', 'due_date' => today(), 'amount' => 15000, 'description' => 'Receita operacional exemplo'], $actor);
            $service->receive($rec, $actor);
            $pay = $service->create(['unit_id' => $unitId, 'financial_account_id' => $account->id, 'cost_center_id' => $hd->id, 'category_id' => $supply->id, 'transaction_type' => FinancialTransactionType::Payable->value, 'document_number' => 'FIN-DEMO-PAY', 'due_date' => today(), 'amount' => 4200, 'description' => 'Despesa de insumos exemplo'], $actor);
            $service->pay($pay, $actor);
            $taxTx = $service->create(['unit_id' => $unitId, 'financial_account_id' => $account->id, 'cost_center_id' => $admin->id, 'category_id' => $tax->id, 'transaction_type' => FinancialTransactionType::Payable->value, 'document_number' => 'FIN-DEMO-TAX', 'due_date' => today(), 'amount' => 900, 'description' => 'Imposto exemplo'], $actor);
            $service->pay($taxTx, $actor);
        }app(FinancialDreService::class)->generate((int) now()->month, (int) now()->year, $unitId, $actor);
    }
}
