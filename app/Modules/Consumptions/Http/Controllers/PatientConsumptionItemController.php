<?php

namespace App\Modules\Consumptions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Consumptions\Http\Requests\StorePatientConsumptionItemRequest;
use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionItem;
use App\Modules\Consumptions\Services\PatientConsumptionItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PatientConsumptionItemController extends Controller
{
    public function store(StorePatientConsumptionItemRequest $request, PatientConsumption $consumption, PatientConsumptionItemService $service): RedirectResponse
    {
        $this->authorize('update', $consumption);
        $service->create($consumption, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Item incluído com saldo validado.');
    }

    public function return(Request $request, PatientConsumption $consumption, PatientConsumptionItem $item, PatientConsumptionItemService $service): RedirectResponse
    {
        $this->authorize('return', $item);
        abort_unless((int) $item->patient_consumption_id === (int) $consumption->id, 404);
        $service->return($item, (float) $request->input('quantity'), $request->user(), $request);

        return back()->with('success', 'Devolução registrada.');
    }

    public function waste(Request $request, PatientConsumption $consumption, PatientConsumptionItem $item, PatientConsumptionItemService $service): RedirectResponse
    {
        $this->authorize('waste', $item);
        abort_unless((int) $item->patient_consumption_id === (int) $consumption->id, 404);
        $service->waste($item, (float) $request->input('quantity'), $request->string('reason')->toString(), $request->user(), $request);

        return back()->with('success', 'Perda registrada.');
    }
}
