<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Financial\Enums\FinancialCashFlowType;
use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancialTransactionService
{
    public function __construct(private readonly FinancialCashFlowService $cashFlow, private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(array $data, User $actor, ?Request $request = null): FinancialTransaction
    {
        $this->validateBusinessRules($data);
        $net = $this->netAmount($data);
        $transaction = FinancialTransaction::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'status' => $data['status'] ?? FinancialTransactionStatus::Pending->value, 'net_amount' => $net, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('financial.transaction_created', $transaction, $this->metadata($transaction), $request);

        return $transaction->refresh();
    }

    public function update(FinancialTransaction $transaction, array $data, User $actor, ?Request $request = null): FinancialTransaction
    {
        if ($transaction->status === FinancialTransactionStatus::Paid) {
            throw ValidationException::withMessages(['status' => 'Transação paga exige reversão controlada antes de alteração.']);
        }$this->validateBusinessRules($data + $transaction->toArray());
        $transaction->fill($data + ['net_amount' => $this->netAmount($data + $transaction->toArray()), 'updated_by' => $actor->id])->save();
        $this->audit->info('financial.transaction_updated', $transaction, $this->metadata($transaction), $request);

        return $transaction->refresh();
    }

    public function pay(FinancialTransaction $transaction, User $actor, ?Request $request = null): FinancialTransaction
    {
        return $this->settle($transaction, FinancialCashFlowType::Outflow, $actor, $request, 'financial.payment_done');
    }

    public function receive(FinancialTransaction $transaction, User $actor, ?Request $request = null): FinancialTransaction
    {
        return $this->settle($transaction, FinancialCashFlowType::Inflow, $actor, $request, 'financial.receipt_done');
    }

    public function cancel(FinancialTransaction $transaction, User $actor, ?string $reason = null, ?Request $request = null): FinancialTransaction
    {
        if ($transaction->status === FinancialTransactionStatus::Paid) {
            throw ValidationException::withMessages(['status' => 'Conta paga não pode ser cancelada sem reversão controlada.']);
        }$transaction->forceFill(['status' => FinancialTransactionStatus::Cancelled->value, 'notes' => trim(($transaction->notes ? $transaction->notes."\n" : '').'Cancelamento: '.($reason ?: 'sem observação')), 'updated_by' => $actor->id])->save();
        $this->audit->warning('financial.transaction_cancelled', $transaction, $this->metadata($transaction) + ['reason' => $reason], $request);

        return $transaction->refresh();
    }

    private function settle(FinancialTransaction $transaction, FinancialCashFlowType $flowType, User $actor, ?Request $request, string $event): FinancialTransaction
    {
        return DB::transaction(function () use ($transaction, $flowType, $actor, $request, $event) {
            if ($transaction->status === FinancialTransactionStatus::Cancelled) {
                throw ValidationException::withMessages(['status' => 'Transação cancelada não altera saldo.']);
            }if ($transaction->status === FinancialTransactionStatus::Paid) {
                return $transaction;
            }$amount = (float) ($transaction->net_amount ?: $transaction->amount);
            $this->cashFlow->record($transaction, $flowType, $amount, $actor, $request, $flowType === FinancialCashFlowType::Inflow ? 'Recebimento financeiro' : 'Pagamento financeiro');
            $transaction->forceFill(['status' => FinancialTransactionStatus::Paid->value, 'paid_at' => now(), 'updated_by' => $actor->id])->save();
            $this->audit->info($event, $transaction, $this->metadata($transaction) + ['amount' => $amount], $request);
            $this->notifications->notifyPermission('financial_transactions.view', ['title' => $flowType === FinancialCashFlowType::Inflow ? 'Recebimento realizado' : 'Pagamento realizado', 'message' => $transaction->description ?: 'Movimentação financeira confirmada', 'category' => 'financial', 'severity' => 'info', 'unit_id' => $transaction->unit_id, 'metadata' => $this->metadata($transaction)]);

            return $transaction->refresh();
        });
    }

    private function validateBusinessRules(array $data): void
    {
        if (in_array($data['transaction_type'] ?? null, [FinancialTransactionType::Payable->value, FinancialTransactionType::Receivable->value, FinancialTransactionType::Payroll->value], true) && blank($data['cost_center_id'] ?? null)) {
            throw ValidationException::withMessages(['cost_center_id' => 'Receitas e despesas exigem centro de custo.']);
        }if (($data['transaction_type'] ?? null) === FinancialTransactionType::Adjustment->value && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages(['notes' => 'Ajuste financeiro exige justificativa.']);
        }
    }

    private function netAmount(array $data): float
    {
        return (float) ($data['amount'] ?? 0) - (float) ($data['discount_amount'] ?? 0) + (float) ($data['interest_amount'] ?? 0) + (float) ($data['penalty_amount'] ?? 0);
    }

    private function metadata(FinancialTransaction $t): array
    {
        return ['transaction_id' => $t->id, 'account_id' => $t->financial_account_id, 'amount' => $t->net_amount ?? $t->amount, 'cost_center_id' => $t->cost_center_id, 'category_id' => $t->category_id, 'patient_id' => $t->patient_id, 'supplier_id' => $t->supplier_id, 'unit_id' => $t->unit_id];
    }
}
