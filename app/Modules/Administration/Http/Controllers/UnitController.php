<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Enums\UnitType;
use App\Modules\Administration\Http\Requests\AssignUserToUnitRequest;
use App\Modules\Administration\Http\Requests\StoreUnitRequest;
use App\Modules\Administration\Http\Requests\UpdateUnitRequest;
use App\Modules\Administration\Models\Clinic;
use App\Modules\Administration\Models\Organization;
use App\Modules\Administration\Models\Unit;
use App\Modules\Administration\Services\UnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Unit::class);

        return view('pages.administration.units.index', [
            'units' => Unit::query()
                ->with(['organization', 'clinic'])
                ->withCount('users')
                ->search($request->string('search')->toString())
                ->when($request->integer('organization_id'), fn ($query, int $id) => $query->byOrganization($id))
                ->when($request->integer('clinic_id'), fn ($query, int $id) => $query->byClinic($id))
                ->when($request->string('status')->toString() === 'active', fn ($query) => $query->active())
                ->when($request->string('status')->toString() === 'inactive', fn ($query) => $query->inactive())
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'organizations' => Organization::query()->active()->orderBy('trade_name')->get(),
            'clinics' => Clinic::query()->active()->orderBy('trade_name')->get(),
            'filters' => $request->only(['search', 'organization_id', 'clinic_id', 'status']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Unit::class);

        return view('pages.administration.units.create', $this->formData(new Unit([
            'active' => true,
            'type' => UnitType::DialysisCenter->value,
            'timezone' => config('app.timezone', 'America/Sao_Paulo'),
            'address_country' => 'BR',
        ])));
    }

    public function store(StoreUnitRequest $request, UnitService $service): RedirectResponse
    {
        $service->create($this->normalizedData($request), $request);

        return redirect()->route('administration.units.index')->with('status', 'Unidade criada com isolamento multiunidade.');
    }

    public function edit(Unit $unit): View
    {
        $this->authorize('update', $unit);

        return view('pages.administration.units.edit', $this->formData($unit->load('users')));
    }

    public function update(UpdateUnitRequest $request, Unit $unit, UnitService $service): RedirectResponse
    {
        $service->update($unit, $this->normalizedData($request), $request);

        return redirect()->route('administration.units.index')->with('status', 'Unidade atualizada com auditoria.');
    }

    public function assignUser(AssignUserToUnitRequest $request, Unit $unit, UnitService $service): RedirectResponse
    {
        $this->authorize('assignUsers', $unit);

        $service->assignUser(
            $unit,
            User::query()->findOrFail($request->integer('user_id')),
            $request,
            $request->string('role_context')->toString() ?: null,
            $request->boolean('is_default')
        );

        return back()->with('status', 'Usuario vinculado a unidade.');
    }

    public function detachUser(Request $request, Unit $unit, User $user, UnitService $service): RedirectResponse
    {
        $this->authorize('assignUsers', $unit);

        $request->validate(['user_id' => ['sometimes', 'integer']]);
        $service->detachUser($unit, $user, $request);

        return back()->with('status', 'Usuario removido da unidade.');
    }

    private function formData(Unit $unit): array
    {
        return [
            'unit' => $unit,
            'organizations' => Organization::query()->active()->orderBy('trade_name')->get(),
            'clinics' => Clinic::query()->active()->orderBy('trade_name')->get(),
            'users' => User::query()->active()->orderBy('first_name')->orderBy('last_name')->get(),
            'types' => UnitType::cases(),
        ];
    }

    private function normalizedData(Request $request): array
    {
        return $request->validated() + [
            'active' => $request->boolean('active'),
            'is_main' => $request->boolean('is_main'),
        ];
    }
}
