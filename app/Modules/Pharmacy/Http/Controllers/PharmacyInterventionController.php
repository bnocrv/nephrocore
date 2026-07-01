<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use App\Modules\Pharmacy\Services\PharmacyInterventionService;
use App\Modules\Pharmacy\Services\PharmacySearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyInterventionController extends Controller
{
    public function index(Request $r, PharmacySearchService $s): View
    {
        $this->authorize('viewAny', PharmacyIntervention::class);

        return view('pages.pharmacy.interventions.index', ['interventions' => $s->interventions($r->all())]);
    }

    public function show(PharmacyIntervention $intervention): View
    {
        $this->authorize('view', $intervention);

        return view('pages.pharmacy.interventions.show', ['intervention' => $intervention->load(['patient', 'prescription', 'review'])]);
    }

    public function resolve(Request $r, PharmacyIntervention $intervention, PharmacyInterventionService $s): RedirectResponse
    {
        $this->authorize('resolve', $intervention);
        $s->resolve($intervention, $r->only(['outcome', 'accepted']), $r->user(), $r);

        return back()->with('success', 'Intervenção resolvida.');
    }
}
