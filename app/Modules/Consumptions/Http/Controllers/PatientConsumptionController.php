<?php

namespace App\Modules\Consumptions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Consumptions\Http\Requests\StorePatientConsumptionRequest;
use App\Modules\Consumptions\Http\Requests\UpdatePatientConsumptionRequest;
use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Services\PatientConsumptionService;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientConsumptionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PatientConsumption::class);
        $consumptions = PatientConsumption::query()->with(['patient', 'hemodialysisSession', 'items'])->forCurrentUnit()->latest('occurred_at')->paginate(20);

        return view('pages.consumptions.index', compact('consumptions'));
    }

    public function create(): View
    {
        $this->authorize('create', PatientConsumption::class);

        return view('pages.consumptions.create', $this->formData());
    }

    public function store(StorePatientConsumptionRequest $request, PatientConsumptionService $service): RedirectResponse
    {
        $consumption = $service->create($request->validated() + ['unit_id' => session('current_unit_id')], $request->user(), $request);

        return redirect()->route('consumptions.show', $consumption)->with('success', 'Consumo preparado.');
    }

    public function show(PatientConsumption $consumption): View
    {
        $this->authorize('view', $consumption);

        return view('pages.consumptions.show', ['consumption' => $consumption->load(['patient', 'hemodialysisSession', 'prescription', 'items.inventoryItem', 'items.batch', 'items.movement'])]);
    }

    public function edit(PatientConsumption $consumption): View
    {
        $this->authorize('update', $consumption);

        return view('pages.consumptions.edit', ['consumption' => $consumption] + $this->formData());
    }

    public function update(UpdatePatientConsumptionRequest $request, PatientConsumption $consumption, PatientConsumptionService $service): RedirectResponse
    {
        $service->update($consumption, $request->validated(), $request->user(), $request);

        return redirect()->route('consumptions.show', $consumption)->with('success', 'Consumo atualizado.');
    }

    public function confirm(Request $request, PatientConsumption $consumption, PatientConsumptionService $service): RedirectResponse
    {
        $this->authorize('confirm', $consumption);
        $service->confirm($consumption, $request->user(), $request);

        return back()->with('success', 'Consumo confirmado e estoque baixado.');
    }

    public function cancel(Request $request, PatientConsumption $consumption, PatientConsumptionService $service): RedirectResponse
    {
        $this->authorize('cancel', $consumption);
        $service->cancel($consumption, $request->user(), $request->string('reason')->toString(), $request);

        return back()->with('success', 'Consumo cancelado com reversão controlada quando aplicável.');
    }

    private function formData(): array
    {
        return [
            'patients' => Patient::query()->forCurrentUnit()->orderBy('full_name')->get(),
            'items' => InventoryItem::query()->forCurrentUnit()->active()->orderBy('name')->get(),
        ];
    }
}
