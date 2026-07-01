<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialSearchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialCashFlowController extends Controller
{
    public function index(Request $r, FinancialSearchService $s): View
    {
        abort_unless($r->user()->hasPermission('financial.view'), 403);

        return view('pages.financial.cash-flow.index', ['cashFlows' => $s->cashFlows($r->all())]);
    }
}
