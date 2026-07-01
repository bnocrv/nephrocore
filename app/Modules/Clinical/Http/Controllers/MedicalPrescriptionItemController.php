<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Http\Requests\StoreMedicalPrescriptionItemRequest;
use App\Modules\Clinical\Http\Requests\SuspendMedicalPrescriptionItemRequest;
use App\Modules\Clinical\Http\Requests\UpdateMedicalPrescriptionItemRequest;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\MedicalPrescriptionItemService;
use Illuminate\Http\RedirectResponse;

class MedicalPrescriptionItemController extends Controller
{
    public function store(StoreMedicalPrescriptionItemRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionItemService $service): RedirectResponse
    {
        $this->assertPrescription($patient, $prescription);
        $this->authorize('update', $prescription);
        $service->create($prescription, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Item incluído com validações clínicas básicas.');
    }

    public function update(UpdateMedicalPrescriptionItemRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionItem $item, MedicalPrescriptionItemService $service): RedirectResponse
    {
        $this->assertItem($patient, $prescription, $item);
        $this->authorize('manage', $item);
        $service->update($item, $request->validated(), $request->user(), $request);

        return back()->with('success', 'Item atualizado.');
    }

    public function suspend(SuspendMedicalPrescriptionItemRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionItem $item, MedicalPrescriptionItemService $service): RedirectResponse
    {
        $this->assertItem($patient, $prescription, $item);
        $this->authorize('manage', $item);
        $service->suspend($item, $request->validated()['reason'], $request->user(), $request);

        return back()->with('warning', 'Item suspenso.');
    }

    public function cancel(SuspendMedicalPrescriptionItemRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionItem $item, MedicalPrescriptionItemService $service): RedirectResponse
    {
        $this->assertItem($patient, $prescription, $item);
        $this->authorize('manage', $item);
        $service->cancel($item, $request->validated()['reason'], $request->user(), $request);

        return back()->with('warning', 'Item cancelado.');
    }

    private function assertPrescription(Patient $patient, MedicalPrescription $prescription): void
    {
        abort_unless((int) $prescription->patient_id === (int) $patient->id, 404);
    }

    private function assertItem(Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionItem $item): void
    {
        $this->assertPrescription($patient, $prescription);
        abort_unless((int) $item->prescription_id === (int) $prescription->id, 404);
    }
}
