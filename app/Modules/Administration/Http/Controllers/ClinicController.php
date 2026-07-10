<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Http\Requests\StoreClinicRequest;
use App\Modules\Administration\Http\Requests\UpdateClinicRequest;
use App\Modules\Administration\Models\Clinic;
use App\Modules\Administration\Models\Organization;
use App\Modules\Administration\Services\ClinicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClinicController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Clinic::class);

        return view('pages.administration.clinics.index', [
            'clinics' => Clinic::query()
                ->with('organization')
                ->withCount('units')
                ->search($request->string('search')->toString())
                ->when($request->integer('organization_id'), fn ($query, int $id) => $query->byOrganization($id))
                ->when($request->string('status')->toString() === 'active', fn ($query) => $query->active())
                ->when($request->string('status')->toString() === 'inactive', fn ($query) => $query->inactive())
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'organizations' => Organization::query()->active()->orderBy('trade_name')->get(),
            'filters' => $request->only(['search', 'organization_id', 'status']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Clinic::class);

        return view('pages.administration.clinics.create', $this->formData(new Clinic(['active' => true])));
    }

    public function store(StoreClinicRequest $request, ClinicService $service): RedirectResponse
    {
        $service->create($this->normalizedData($request), $request);

        return redirect()->route('administration.clinics.index')->with('status', 'Clinica criada e vinculada a organizacao.');
    }

    public function edit(Clinic $clinic): View
    {
        $this->authorize('update', $clinic);

        return view('pages.administration.clinics.edit', $this->formData($clinic));
    }

    public function update(UpdateClinicRequest $request, Clinic $clinic, ClinicService $service): RedirectResponse
    {
        $service->update($clinic, $this->normalizedData($request), $request);

        return redirect()->route('administration.clinics.index')->with('status', 'Clinica atualizada com auditoria.');
    }

    private function formData(Clinic $clinic): array
    {
        return [
            'clinic' => $clinic,
            'organizations' => Organization::query()->active()->orderBy('trade_name')->get(),
        ];
    }

    private function normalizedData(Request $request): array
    {
        return $request->validated() + ['active' => $request->boolean('active')];
    }
}
