<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialAccount;
use Illuminate\Http\Request;

class FinancialAccountService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): FinancialAccount
    {
        $account = FinancialAccount::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('financial.account_created', $account, ['account_id' => $account->id, 'unit_id' => $account->unit_id, 'balance' => $account->balance], $request);

        return $account;
    }

    public function update(FinancialAccount $account, array $data, User $actor, ?Request $request = null): FinancialAccount
    {
        $account->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->info('financial.account_updated', $account, ['account_id' => $account->id, 'unit_id' => $account->unit_id], $request);

        return $account->refresh();
    }
}
