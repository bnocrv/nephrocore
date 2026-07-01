<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialGlossImpactAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialGlossAnalysisController extends Controller
{
    public function __invoke(Request $r, FinancialGlossImpactAnalysisService $s): View
    {
        abort_unless($r->user()->hasPermission('financial_analysis.glosses'), 403);

        return view('pages.financial.analysis.glosses', ['data' => $s->analyze(session('current_unit_id'), (int) $r->input('month', now()->month), (int) $r->input('year', now()->year))]);
    }
}
