<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Models\FinancialDreSnapshot;
use App\Modules\Financial\Services\FinancialDreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialDreController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_dre.view'), 403);

        return view('pages.financial.dre.index', ['snapshots' => FinancialDreSnapshot::query()->forCurrentUnit()->orWhereNull('unit_id')->latest('generated_at')->paginate(20)]);
    }

    public function generate(Request $r, FinancialDreService $s): RedirectResponse
    {
        abort_unless($r->user()->hasPermission('financial_dre.generate'), 403);
        $s->generate((int) $r->input('month', now()->month), (int) $r->input('year', now()->year), session('current_unit_id'), $r->user(), $r);

        return back()->with('success', 'DRE gerada e congelada em snapshot.');
    }
}
