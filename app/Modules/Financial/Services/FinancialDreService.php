<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Enums\FinancialCategoryType;
use App\Modules\Financial\Models\FinancialDreSnapshot;
use App\Modules\Financial\Models\FinancialTransaction;
use Illuminate\Http\Request;

class FinancialDreService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function generate(int $month, int $year, ?int $unitId, User $actor, ?Request $request = null): FinancialDreSnapshot
    {
        $query = FinancialTransaction::query()->validForDre()->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->with('category');
        $transactions = $query->get();
        $gross = (float) $transactions->filter(fn ($t) => $t->category?->category_type === FinancialCategoryType::Revenue)->sum('net_amount');
        $payroll = (float) $transactions->filter(fn ($t) => $t->category?->category_type === FinancialCategoryType::Payroll)->sum('net_amount');
        $supply = (float) $transactions->filter(fn ($t) => $t->category?->category_type === FinancialCategoryType::Supply)->sum('net_amount');
        $tax = (float) $transactions->filter(fn ($t) => $t->category?->category_type === FinancialCategoryType::Tax)->sum('net_amount');
        $operational = (float) $transactions->filter(fn ($t) => in_array($t->category?->category_type, [FinancialCategoryType::Expense, FinancialCategoryType::Investment, FinancialCategoryType::Other], true))->sum('net_amount');
        $snapshot = FinancialDreSnapshot::query()->updateOrCreate(['unit_id' => $unitId, 'reference_month' => $month, 'reference_year' => $year], ['gross_revenue' => $gross, 'operational_expenses' => $operational, 'payroll_expenses' => $payroll, 'supply_expenses' => $supply, 'tax_expenses' => $tax, 'net_profit' => $gross - $operational - $payroll - $supply - $tax, 'generated_at' => now(), 'generated_by' => $actor->id, 'metadata' => ['transactions' => $transactions->count()]]);
        $this->audit->info('financial.dre_generated', $snapshot, ['unit_id' => $unitId, 'month' => $month, 'year' => $year, 'net_profit' => $snapshot->net_profit], $request);

        return $snapshot->refresh();
    }
}
