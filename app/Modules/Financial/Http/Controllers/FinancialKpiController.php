<?php

namespace App\Modules\Financial\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Financial\Models\FinancialKpiSnapshot;
use App\Modules\Financial\Services\FinancialKpiSnapshotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialKpiController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('financial_kpis.view'), 403);

        return view('pages.financial.kpis.index', ['snapshots' => FinancialKpiSnapshot::query()->forCurrentUnit()->latest('reference_date')->paginate(40)]);
    }

    public function generate(Request $r, FinancialKpiSnapshotService $s): RedirectResponse
    {
        abort_unless($r->user()->hasPermission('financial_kpis.generate'), 403);
        $s->generate(session('current_unit_id'), today(), $r->user());

        return back()->with('success', 'Snapshot de KPIs gerado.');
    }
}
