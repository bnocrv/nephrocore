<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGloss;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsuranceBillingGlossController extends Controller
{
    public function index(): View
    {
        return view('pages.insurance-billing.glosses.index', [
            'glosses' => InsuranceBillingGloss::query()->forCurrentUnit()->latest()->paginate(),
        ]);
    }

    public function show(InsuranceBillingGloss $gloss): View
    {
        return view('pages.insurance-billing.glosses.show', compact('gloss'));
    }

    public function resolve(Request $request, InsuranceBillingGloss $gloss): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_glosses.resolve'), 403);

        $status = $request->input('accepted') ? InsuranceGlossStatus::Accepted : InsuranceGlossStatus::Resolved;

        $gloss->forceFill([
            'status' => $status,
            'accepted_amount' => $request->input('accepted_amount', $request->input('accepted') ? $gloss->glossed_amount : 0),
            'resolved_at' => now(),
            'resolved_by' => $request->user()->id,
            'metadata' => array_filter(($gloss->metadata ?? []) + ['resolution' => $request->input('resolution')]),
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Glosa atualizada.');
    }
}
