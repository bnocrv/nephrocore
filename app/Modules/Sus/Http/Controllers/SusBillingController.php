<?php

namespace App\Modules\Sus\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sus\Enums\SusBillingType;
use App\Modules\Sus\Http\Requests\GenerateSusBillingRequest;
use App\Modules\Sus\Models\SusBilling;
use App\Modules\Sus\Models\SusCompetency;
use App\Modules\Sus\Services\SusBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SusBillingController extends Controller
{
    public function index(Request $r): View
    {
        abort_unless($r->user()->hasPermission('sus_billings.view'), 403);

        return view('pages.sus.billings.index', ['billings' => SusBilling::query()->forCurrentUnit()->with('competency')->latest()->paginate(), 'competencies' => SusCompetency::query()->forCurrentUnit()->where('status', 'open')->get()]);
    }

    public function show(Request $r, SusBilling $billing): View
    {
        abort_unless($r->user()->can('view', $billing), 403);

        return view('pages.sus.billings.show', ['billing' => $billing->load(['competency', 'items.patient', 'items.glosses'])]);
    }

    public function generate(GenerateSusBillingRequest $r, SusBillingService $service): RedirectResponse
    {
        $b = $service->generate(SusCompetency::query()->forCurrentUnit()->findOrFail($r->integer('competency_id')), SusBillingType::from($r->string('billing_type')->toString()), $r->user(), $r);

        return redirect()->route('sus.billings.show', $b);
    }

    public function validateBilling(Request $r, SusBilling $billing, SusBillingService $service): RedirectResponse
    {
        abort_unless($r->user()->hasPermission('sus_billings.validate') && $r->user()->can('view', $billing), 403);
        $service->validate($billing, $r->user(), $r);

        return back()->with('status', 'Faturamento validado.');
    }

    public function export(Request $r, SusBilling $billing, SusBillingService $service): RedirectResponse
    {
        abort_unless($r->user()->can('export', $billing), 403);
        $service->export($billing, $r->user(), $r);

        return back()->with('status', 'Exportação preparada concluída.');
    }
}
