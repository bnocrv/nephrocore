<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InsuranceBilling\Services\InsuranceBillingDashboardService;
use Illuminate\Http\Request;

class InsuranceBillingDashboardController extends Controller
{
    public function __invoke(Request $r, InsuranceBillingDashboardService $s)
    {
        abort_unless($r->user()->hasPermission('insurance_billing.dashboard'), 403);

        return view('pages.insurance-billing.dashboard', ['metrics' => $s->metrics(session('current_unit_id'))]);
    }
}
