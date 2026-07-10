<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Financial\Http\Requests\StoreFinancialTransactionRequest;
use App\Modules\Financial\Http\Requests\UpdateFinancialTransactionRequest;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialCategory;
use App\Modules\Financial\Models\FinancialCostCenter;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\Financial\Services\FinancialSearchService;
use App\Modules\Financial\Services\FinancialTransactionService;
use App\Modules\Inventory\Models\InventorySupplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialTransactionController extends Controller
{
    public function index(Request $r, FinancialSearchService $s): View
    {
        $this->authorize('viewAny', FinancialTransaction::class);

        return view('pages.financial.transactions.index', ['transactions' => $s->transactions($r->all())]);
    }

    public function create(): View
    {
        $this->authorize('create', FinancialTransaction::class);

        return view('pages.financial.transactions.create', $this->form());
    }

    public function store(StoreFinancialTransactionRequest $r, FinancialTransactionService $s): RedirectResponse
    {
        $t = $s->create($r->validated() + ['unit_id' => session('current_unit_id')], $r->user(), $r);

        return redirect()->route('financial.transactions.show', $t)->with('success', 'Transação financeira preparada.');
    }

    public function show(FinancialTransaction $transaction): View
    {
        $this->authorize('view', $transaction);

        return view('pages.financial.transactions.show', ['transaction' => $transaction->load(['account', 'category', 'costCenter', 'patient', 'supplier', 'cashFlows'])]);
    }

    public function edit(FinancialTransaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('pages.financial.transactions.edit', $this->form() + ['transaction' => $transaction]);
    }

    public function update(UpdateFinancialTransactionRequest $r, FinancialTransaction $transaction, FinancialTransactionService $s): RedirectResponse
    {
        $s->update($transaction, $r->validated(), $r->user(), $r);

        return redirect()->route('financial.transactions.show', $transaction)->with('success', 'Transação atualizada.');
    }

    public function pay(Request $r, FinancialTransaction $transaction, FinancialTransactionService $s): RedirectResponse
    {
        $this->authorize('pay', $transaction);
        $s->pay($transaction, $r->user(), $r);

        return back()->with('success', 'Pagamento registrado com fluxo de caixa.');
    }

    public function receive(Request $r, FinancialTransaction $transaction, FinancialTransactionService $s): RedirectResponse
    {
        $this->authorize('receive', $transaction);
        $s->receive($transaction, $r->user(), $r);

        return back()->with('success', 'Recebimento registrado com fluxo de caixa.');
    }

    public function cancel(Request $r, FinancialTransaction $transaction, FinancialTransactionService $s): RedirectResponse
    {
        $this->authorize('cancel', $transaction);
        $s->cancel($transaction, $r->user(), $r->string('reason')->toString(), $r);

        return back()->with('success', 'Transação cancelada.');
    }

    private function form(): array
    {
        return [
            'accounts' => FinancialAccount::query()->active()->forCurrentUnitOrGlobal()->orderBy('account_name')->get(),
            'categories' => FinancialCategory::query()->active()->forCurrentUnitOrGlobal()->orderBy('name')->get(),
            'costCenters' => FinancialCostCenter::query()->active()->forCurrentUnitOrGlobal()->orderBy('name')->get(),
            'patients' => Patient::query()->forCurrentUnit()->orderBy('full_name')->get(),
            'suppliers' => InventorySupplier::query()->active()->orderBy('legal_name')->get(),
        ];
    }
}
