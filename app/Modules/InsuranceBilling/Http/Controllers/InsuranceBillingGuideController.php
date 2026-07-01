<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Clinical\Models\Patient;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingGuideStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;
use App\Modules\InsuranceBilling\Services\InsuranceBillingGuideService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsuranceBillingGuideController extends Controller
{
    public function index(Request $request, InsuranceBillingSearchService $search): View
    {
        abort_unless($request->user()->hasPermission('insurance_billing_guides.view'), 403);

        return view('pages.insurance-billing.guides.index', [
            'guides' => $search->guides($request->all()),
        ]);
    }

    public function create(): View
    {
        return view('pages.insurance-billing.guides.create', [
            'patients' => Patient::query()->forCurrentUnit()->get(),
            'providers' => InsuranceProvider::active()->get(),
        ]);
    }

    public function store(Request $request, InsuranceBillingGuideService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_guides.create'), 403);

        $guide = $service->create($request->validate([
            'patient_id' => 'required|exists:patients,id',
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'insurance_plan_id' => 'nullable|exists:insurance_plans,id',
            'guide_type' => 'required|string',
        ]), $request->user());

        return redirect()->route('insurance-billing.guides.show', $guide)
            ->with('success', 'Guia criada.');
    }

    public function show(InsuranceBillingGuide $guide): View
    {
        return view('pages.insurance-billing.guides.show', [
            'guide' => $guide->load(['patient', 'items', 'glosses']),
        ]);
    }

    public function edit(InsuranceBillingGuide $guide): View
    {
        return view('pages.insurance-billing.guides.edit', [
            'guide' => $guide,
            'patients' => Patient::query()->forCurrentUnit()->get(),
            'providers' => InsuranceProvider::active()->get(),
        ]);
    }

    public function update(Request $request, InsuranceBillingGuide $guide): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_guides.update'), 403);

        $guide->update($request->validate([
            'provider_guide_number' => 'nullable|string|max:120',
            'operator_guide_number' => 'nullable|string|max:120',
            'service_date' => 'nullable|date',
            'clinical_indication' => 'nullable|string',
            'notes' => 'nullable|string',
        ]) + ['updated_by' => $request->user()->id]);

        return redirect()->route('insurance-billing.guides.show', $guide)
            ->with('success', 'Guia atualizada.');
    }

    public function validateGuide(Request $request, InsuranceBillingGuide $guide, InsuranceBillingGuideService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_guides.validate'), 403);

        $service->validate($guide);

        return back()->with('success', 'Guia validada e pronta para faturamento.');
    }

    public function cancel(Request $request, InsuranceBillingGuide $guide): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('insurance_billing_guides.cancel'), 403);

        $guide->forceFill([
            'status' => InsuranceBillingGuideStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $request->input('reason') ?: 'Cancelada pela operação.',
            'updated_by' => $request->user()->id,
        ])->save();

        return back()->with('success', 'Guia cancelada.');
    }
}
