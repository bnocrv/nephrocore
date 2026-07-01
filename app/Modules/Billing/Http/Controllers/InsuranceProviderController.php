<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Unit;
use App\Modules\Billing\Enums\InsuranceProviderType;
use App\Modules\Billing\Http\Requests\StoreInsuranceProviderRequest;
use App\Modules\Billing\Http\Requests\UpdateInsuranceProviderRequest;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Services\InsuranceProviderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsuranceProviderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InsuranceProvider::class);
        $providers = InsuranceProvider::query()->with('unit')->search($request->string('search')->toString())->when($request->filled('active'), fn ($q) => $q->where('active', $request->boolean('active')))->latest()->paginate(12)->withQueryString();

        return view('pages.billing.insurance-providers.index', compact('providers'));
    }

    public function create(): View
    {
        $this->authorize('create', InsuranceProvider::class);

        return view('pages.billing.insurance-providers.create', $this->formData(new InsuranceProvider));
    }

    public function store(StoreInsuranceProviderRequest $request, InsuranceProviderService $service): RedirectResponse
    {
        $provider = $service->create($request->validated() + ['unit_id' => $request->input('unit_id') ?: session('current_unit_id'), 'active' => $request->boolean('active', true)], $request->user());

        return redirect()->route('billing.insurance-providers.show', $provider)->with('success', 'Operadora cadastrada.');
    }

    public function show(InsuranceProvider $provider): View
    {
        $this->authorize('view', $provider);

        return view('pages.billing.insurance-providers.show', compact('provider'));
    }

    public function edit(InsuranceProvider $provider): View
    {
        $this->authorize('update', $provider);

        return view('pages.billing.insurance-providers.edit', $this->formData($provider));
    }

    public function update(UpdateInsuranceProviderRequest $request, InsuranceProvider $provider, InsuranceProviderService $service): RedirectResponse
    {
        $service->update($provider, $request->validated() + ['active' => $request->boolean('active')], $request->user());

        return redirect()->route('billing.insurance-providers.show', $provider)->with('success', 'Operadora atualizada.');
    }

    private function formData(InsuranceProvider $provider): array
    {
        return ['provider' => $provider, 'types' => InsuranceProviderType::cases(), 'units' => Unit::query()->orderBy('name')->get()];
    }
}
