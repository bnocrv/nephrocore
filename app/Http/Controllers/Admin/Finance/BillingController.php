<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\Billing;
use App\Models\Finance\BillingGuide;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(): View
    {
        return view('finance.billing', [
            'billings' => Billing::query()->with(['guide.patient', 'procedure', 'denials'])->latest('competence_date')->paginate(12),
            'guidesOpen' => BillingGuide::query()->where('status', 'open')->count(),
            'pendingAmount' => Billing::query()->where('status', 'pending')->sum('amount'),
            'deniedAmount' => Billing::query()->where('status', 'denied')->sum('amount'),
        ]);
    }
}
