<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Services\FinancialClosingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FinancialClosingController extends Controller
{
    public function monthly(Request $r, FinancialClosingService $s): RedirectResponse
    {
        abort_unless($r->user()->hasPermission('financial_closing.execute'), 403);
        $s->monthly((int) $r->input('month', now()->subMonth()->month), (int) $r->input('year', now()->subMonth()->year), session('current_unit_id'), $r->user(), $r);

        return back()->with('success', 'Fechamento mensal executado.');
    }
}
