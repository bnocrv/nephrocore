<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialCostAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialCostAnalysisController extends Controller
{
    public function __invoke(Request $r, FinancialCostAnalysisService $s): View
    {
        abort_unless($r->user()->hasPermission('financial_analysis.costs'), 403);

        return view('pages.financial.analysis.costs', ['data' => $s->analyze(session('current_unit_id'), (int) $r->input('month', now()->month), (int) $r->input('year', now()->year))]);
    }
}
