<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Unit;
use App\Modules\Billing\Enums\AccommodationType;
use App\Modules\Billing\Enums\CoverageType;
use App\Modules\Billing\Enums\InsurancePlanCategory;
use App\Modules\Billing\Http\Requests\StoreInsurancePlanRequest;
use App\Modules\Billing\Http\Requests\UpdateInsurancePlanRequest;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Services\InsurancePlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsurancePlanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InsurancePlan::class);
        $plans = InsurancePlan::query()->with('provider')->search($request->string('search')->toString())->latest()->paginate(12)->withQueryString();

        return view('pages.billing.insurance-plans.index', compact('plans'));
    }

    public function create(): View
    {
        $this->authorize('create', InsurancePlan::class);

        return view('pages.billing.insurance-plans.create', $this->formData(new InsurancePlan));
    }

    public function store(StoreInsurancePlanRequest $request, InsurancePlanService $service): RedirectResponse
    {
        $plan = $service->create($request->validated() + ['unit_id' => $request->input('unit_id') ?: session('current_unit_id'), 'active' => $request->boolean('active', true)], $request->user());

        return redirect()->route('billing.insurance-plans.show', $plan)->with('success', 'Plano cadastrado.');
    }

    public function show(InsurancePlan $plan): View
    {
        $this->authorize('view', $plan);

        return view('pages.billing.insurance-plans.show', compact('plan'));
    }

    public function edit(InsurancePlan $plan): View
    {
        $this->authorize('update', $plan);

        return view('pages.billing.insurance-plans.edit', $this->formData($plan));
    }

    public function update(UpdateInsurancePlanRequest $request, InsurancePlan $plan, InsurancePlanService $service): RedirectResponse
    {
        $service->update($plan, $request->validated() + ['active' => $request->boolean('active')], $request->user());

        return redirect()->route('billing.insurance-plans.show', $plan)->with('success', 'Plano atualizado.');
    }

    private function formData(InsurancePlan $plan): array
    {
        return ['plan' => $plan, 'providers' => InsuranceProvider::query()->active()->orderBy('legal_name')->get(), 'categories' => InsurancePlanCategory::cases(), 'coverages' => CoverageType::cases(), 'accommodations' => AccommodationType::cases(), 'units' => Unit::query()->orderBy('name')->get()];
    }
}
