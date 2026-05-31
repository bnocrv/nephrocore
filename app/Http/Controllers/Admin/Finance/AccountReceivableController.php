<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\AccountPayable;
use App\Models\Finance\AccountReceivable;
use App\Models\Finance\Denial;
use Illuminate\View\View;

class AccountReceivableController extends Controller
{
    public function index(): View
    {
        return view('finance.index', [
            'receivables' => AccountReceivable::query()->with(['patient', 'healthInsuranceProvider'])->latest('due_date')->paginate(12),
            'openReceivables' => AccountReceivable::query()->where('status', 'open')->sum('amount'),
            'overdueReceivables' => AccountReceivable::query()->where('status', 'open')->whereDate('due_date', '<', today())->sum('amount'),
            'payables' => AccountPayable::query()->with('supplier')->where('status', 'open')->orderBy('due_date')->limit(5)->get(),
            'denials' => Denial::query()->with('billing')->latest('denied_at')->limit(5)->get(),
        ]);
    }
}
