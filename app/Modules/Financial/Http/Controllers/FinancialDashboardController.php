<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialDashboardController extends Controller
{
    public function __invoke(Request $request, FinancialDashboardService $dashboard): View
    {
        abort_unless($request->user()->hasPermission('financial.dashboard'), 403);

        return view('pages.financial.dashboard', ['metrics' => $dashboard->metrics(session('current_unit_id'))]);
    }
}
