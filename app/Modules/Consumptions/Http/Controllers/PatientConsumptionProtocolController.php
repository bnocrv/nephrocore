<?php

namespace App\Modules\Consumptions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Consumptions\Http\Requests\StorePatientConsumptionProtocolRequest;
use App\Modules\Consumptions\Models\PatientConsumptionProtocol;
use App\Modules\Consumptions\Services\PatientConsumptionProtocolService;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientConsumptionProtocolController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', PatientConsumptionProtocol::class);

        return view('pages.consumptions.protocols.index', ['protocols' => PatientConsumptionProtocol::query()->with('items')->latest()->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', PatientConsumptionProtocol::class);

        return view('pages.consumptions.protocols.create', ['items' => InventoryItem::query()->forCurrentUnit()->active()->orderBy('name')->get()]);
    }

    public function store(StorePatientConsumptionProtocolRequest $request, PatientConsumptionProtocolService $service): RedirectResponse
    {
        $protocol = $service->create($request->validated() + ['unit_id' => session('current_unit_id'), 'active' => $request->boolean('active', true)], $request->user(), $request);

        return redirect()->route('consumptions.protocols.show', $protocol)->with('success', 'Protocolo criado.');
    }

    public function show(PatientConsumptionProtocol $protocol): View
    {
        $this->authorize('view', $protocol);

        return view('pages.consumptions.protocols.show', ['protocol' => $protocol->load('items.inventoryItem')]);
    }

    public function update(StorePatientConsumptionProtocolRequest $request, PatientConsumptionProtocol $protocol, PatientConsumptionProtocolService $service): RedirectResponse
    {
        $service->update($protocol, $request->validated() + ['active' => $request->boolean('active')], $request->user(), $request);

        return redirect()->route('consumptions.protocols.show', $protocol)->with('success', 'Protocolo atualizado.');
    }
}
