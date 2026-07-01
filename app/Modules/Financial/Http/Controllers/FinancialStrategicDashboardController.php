<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialStrategicDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialStrategicDashboardController extends Controller
{
    public function __invoke(Request $r, FinancialStrategicDashboardService $s): View
    {
        abort_unless($r->user()->hasPermission('financial_strategic_dashboard.view'), 403);

        return view('pages.financial.strategic-dashboard', ['metrics' => $s->metrics(session('current_unit_id'))]);
    }
}
