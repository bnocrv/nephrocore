<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialRevenueAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialRevenueAnalysisController extends Controller
{
    public function __invoke(Request $r, FinancialRevenueAnalysisService $s): View
    {
        abort_unless($r->user()->hasPermission('financial_analysis.revenues'), 403);

        return view('pages.financial.analysis.revenues', ['data' => $s->analyze(session('current_unit_id'), (int) $r->input('month', now()->month), (int) $r->input('year', now()->year))]);
    }
}
