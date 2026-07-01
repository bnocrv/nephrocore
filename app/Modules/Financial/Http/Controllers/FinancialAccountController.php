<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Http\Requests\StoreFinancialAccountRequest;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Services\FinancialAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FinancialAccountController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', FinancialAccount::class);

        return view('pages.financial.accounts.index', ['accounts' => FinancialAccount::query()->forCurrentUnit()->orWhereNull('unit_id')->latest()->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', FinancialAccount::class);

        return view('pages.financial.accounts.create');
    }

    public function store(StoreFinancialAccountRequest $r, FinancialAccountService $s): RedirectResponse
    {
        $s->create($r->validated() + ['unit_id' => session('current_unit_id'), 'active' => $r->boolean('active', true)], $r->user(), $r);

        return redirect()->route('financial.accounts.index')->with('success', 'Conta financeira criada.');
    }
}
