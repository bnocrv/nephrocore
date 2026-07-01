<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Financial\Enums\FinancialCashFlowType;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialCashFlow;
use App\Modules\Financial\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancialCashFlowService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function record(FinancialTransaction $transaction, FinancialCashFlowType $type, float $amount, User $actor, ?Request $request = null, ?string $notes = null): FinancialCashFlow
    {
        return DB::transaction(function () use ($transaction, $type, $amount, $actor, $request, $notes) {
            $account = $transaction->account()->lockForUpdate()->first();
            if (! $account) {
                throw ValidationException::withMessages(['financial_account_id' => 'Fluxo de caixa exige conta financeira.']);
            }$delta = $type === FinancialCashFlowType::Inflow ? $amount : -$amount;
            $account->forceFill(['balance' => (float) $account->balance + $delta, 'updated_by' => $actor->id])->save();
            $flow = FinancialCashFlow::query()->create(['unit_id' => $transaction->unit_id, 'transaction_id' => $transaction->id, 'financial_account_id' => $account->id, 'flow_type' => $type->value, 'occurred_at' => now(), 'amount' => $amount, 'balance_after' => $account->balance, 'notes' => $notes, 'metadata' => ['transaction_type' => $transaction->transaction_type?->value ?? $transaction->transaction_type], 'created_by' => $actor->id]);
            $this->audit->info('financial.cash_flow_recorded', $flow, $this->metadata($transaction) + ['account_id' => $account->id, 'flow_type' => $type->value, 'amount' => $amount, 'balance_after' => $account->balance], $request);

            return $flow;
        });
    }

    public function transfer(FinancialAccount $from, FinancialAccount $to, float $amount, User $actor, ?Request $request = null, ?string $notes = null): array
    {
        return DB::transaction(function () use ($from, $to, $amount, $actor, $request, $notes) {
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Transferência exige valor positivo.']);
            }$out = FinancialTransaction::query()->create(['unit_id' => $from->unit_id ?? session('current_unit_id'), 'financial_account_id' => $from->id, 'transaction_type' => 'transfer', 'status' => 'paid', 'paid_at' => now(), 'amount' => $amount, 'net_amount' => $amount, 'description' => 'Transferência entre contas', 'notes' => $notes, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $in = FinancialTransaction::query()->create(['unit_id' => $to->unit_id ?? $from->unit_id ?? session('current_unit_id'), 'financial_account_id' => $to->id, 'transaction_type' => 'transfer', 'status' => 'paid', 'paid_at' => now(), 'amount' => $amount, 'net_amount' => $amount, 'description' => 'Transferência entre contas', 'notes' => $notes, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $outFlow = $this->record($out, FinancialCashFlowType::Outflow, $amount, $actor, $request, $notes);
            $inFlow = $this->record($in, FinancialCashFlowType::Inflow, $amount, $actor, $request, $notes);

            return [$outFlow, $inFlow];
        });
    }

    private function metadata(FinancialTransaction $t): array
    {
        return ['transaction_id' => $t->id, 'account_id' => $t->financial_account_id, 'amount' => $t->net_amount ?? $t->amount, 'cost_center_id' => $t->cost_center_id, 'category_id' => $t->category_id, 'patient_id' => $t->patient_id, 'supplier_id' => $t->supplier_id, 'unit_id' => $t->unit_id];
    }
}
