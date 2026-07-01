<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialComparativeAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialComparativeAnalysisController extends Controller
{
    public function __invoke(Request $r, FinancialComparativeAnalysisService $s): View
    {
        abort_unless($r->user()->hasPermission('financial_analysis.comparative'), 403);

        return view('pages.financial.analysis.comparative', ['data' => $s->monthly(session('current_unit_id'), (int) $r->input('month', now()->month), (int) $r->input('year', now()->year))]);
    }
}
