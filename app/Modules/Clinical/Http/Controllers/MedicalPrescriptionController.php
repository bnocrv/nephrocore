<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\DurationUnit;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use App\Modules\Clinical\Enums\MedicationFrequency;
use App\Modules\Clinical\Enums\MedicationRoute;
use App\Modules\Clinical\Http\Requests\CancelMedicalPrescriptionRequest;
use App\Modules\Clinical\Http\Requests\FinalizeMedicalPrescriptionRequest;
use App\Modules\Clinical\Http\Requests\StoreMedicalPrescriptionRequest;
use App\Modules\Clinical\Http\Requests\UpdateMedicalPrescriptionRequest;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ClinicalProfileSummaryService;
use App\Modules\Clinical\Services\MedicalPrescriptionService;
use App\Modules\Clinical\Services\PrescriptionFinalizeService;
use App\Modules\Clinical\Services\PrescriptionSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicalPrescriptionController extends Controller
{
    public function index(Request $request, Patient $patient, PrescriptionSearchService $search): View
    {
        $this->authorize('viewAny', [MedicalPrescription::class, $patient]);

        return view('pages.clinical.patients.medical-record.prescriptions.index', $this->data($patient) + ['prescriptions' => $search->paginate($patient, $request->only(['search', 'status', 'prescription_type', 'alerts', 'doctor_id', 'from', 'to'])), 'filters' => $request->only(['search', 'status', 'prescription_type', 'alerts', 'doctor_id', 'from', 'to']), 'metrics' => ['drafts' => $patient->medicalPrescriptions()->draft()->count(), 'finalized' => $patient->medicalPrescriptions()->finalized()->count(), 'alerts' => $patient->medicalPrescriptions()->where('has_alert', true)->count(), 'active_items' => MedicalPrescriptionItem::query()->where('patient_id', $patient->id)->active()->count()]]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [MedicalPrescription::class, $patient]);

        return view('pages.clinical.patients.medical-record.prescriptions.create', $this->data($patient, new MedicalPrescription(['prescription_type' => 'medication', 'prescribed_at' => now()])));
    }

    public function store(StoreMedicalPrescriptionRequest $request, Patient $patient, MedicalPrescriptionService $service): RedirectResponse
    {
        $this->authorize('create', [MedicalPrescription::class, $patient]);
        $p = $service->create($patient, $this->payload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.prescriptions.show', [$patient, $p])->with('success', 'Prescrição criada como rascunho.');
    }

    public function show(Patient $patient, MedicalPrescription $prescription): View
    {
        $this->assertPatient($patient, $prescription);
        $this->authorize('view', $prescription);

        return view('pages.clinical.patients.medical-record.prescriptions.show', $this->data($patient, $prescription->load('items', 'createdBy', 'finalizedBy')));
    }

    public function edit(Patient $patient, MedicalPrescription $prescription): View
    {
        $this->assertPatient($patient, $prescription);
        $this->authorize('update', $prescription);

        return view('pages.clinical.patients.medical-record.prescriptions.edit', $this->data($patient, $prescription));
    }

    public function update(UpdateMedicalPrescriptionRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $prescription);
        $this->authorize('update', $prescription);
        $service->update($prescription, $this->payload($request), $request->user(), $request);

        return redirect()->route('clinical.patients.medical-record.prescriptions.show', [$patient, $prescription])->with('success', 'Prescrição atualizada.');
    }

    public function finalize(FinalizeMedicalPrescriptionRequest $request, Patient $patient, MedicalPrescription $prescription, PrescriptionFinalizeService $service): RedirectResponse
    {
        $this->assertPatient($patient, $prescription);
        $this->authorize('finalize', $prescription);
        $service->finalize($prescription, $request->user(), $request);

        return back()->with('success', 'Prescrição finalizada e vinculada ao prontuário.');
    }

    public function cancel(CancelMedicalPrescriptionRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $prescription);
        $this->authorize('cancel', $prescription);
        $service->cancel($prescription, $request->validated()['reason'], $request->user(), $request);

        return back()->with('warning', 'Prescrição cancelada.');
    }

    public function suspend(CancelMedicalPrescriptionRequest $request, Patient $patient, MedicalPrescription $prescription, MedicalPrescriptionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $prescription);
        $this->authorize('suspend', $prescription);
        $service->suspend($prescription, $request->validated()['reason'], $request->user(), $request);

        return back()->with('warning', 'Prescrição suspensa.');
    }

    private function data(Patient $patient, ?MedicalPrescription $prescription = null): array
    {
        return ['patient' => $patient, 'prescription' => $prescription, 'statuses' => MedicalPrescriptionStatus::cases(), 'types' => MedicalPrescriptionType::cases(), 'routes' => MedicationRoute::cases(), 'frequencies' => MedicationFrequency::cases(), 'durationUnits' => DurationUnit::cases(), 'clinicalProfile' => app(ClinicalProfileSummaryService::class)->forPatient($patient)];
    }

    private function assertPatient(Patient $patient, MedicalPrescription $prescription): void
    {
        abort_unless((int) $prescription->patient_id === (int) $patient->id, 404);
    }

    private function payload(Request $request): array
    {
        $data = $request->validated();
        $data['is_important'] = $request->boolean('is_important');

        return $data;
    }
}
