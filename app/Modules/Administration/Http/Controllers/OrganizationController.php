<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreOrganizationRequest;
use App\Modules\Administration\Http\Requests\UpdateOrganizationRequest;
use App\Modules\Administration\Models\Organization;
use App\Modules\Administration\Services\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Organization::class);

        return view('pages.administration.organizations.index', [
            'organizations' => Organization::query()
                ->withCount(['clinics', 'units'])
                ->search($request->string('search')->toString())
                ->when($request->string('status')->toString() === 'active', fn ($query) => $query->active())
                ->when($request->string('status')->toString() === 'inactive', fn ($query) => $query->inactive())
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Organization::class);

        return view('pages.administration.organizations.create', [
            'organization' => new Organization(['document_type' => 'cnpj', 'active' => true]),
        ]);
    }

    public function store(StoreOrganizationRequest $request, OrganizationService $service): RedirectResponse
    {
        $service->create($this->normalizedData($request), $request);

        return redirect()->route('administration.organizations.index')->with('status', 'Organizacao criada com governanca multiunidade.');
    }

    public function edit(Organization $organization): View
    {
        $this->authorize('update', $organization);

        return view('pages.administration.organizations.edit', compact('organization'));
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization, OrganizationService $service): RedirectResponse
    {
        $service->update($organization, $this->normalizedData($request), $request);

        return redirect()->route('administration.organizations.index')->with('status', 'Organizacao atualizada com auditoria.');
    }

    private function normalizedData(Request $request): array
    {
        return $request->validated() + ['active' => $request->boolean('active')];
    }
}
