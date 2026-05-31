<?php

namespace App\Modules\Dialysis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisPrescriptionAnticoagulationType;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Http\Requests\CancelDialysisPrescriptionRequest;
use App\Modules\Dialysis\Http\Requests\CreateDialysisPrescriptionVersionRequest;
use App\Modules\Dialysis\Http\Requests\FinalizeDialysisPrescriptionRequest;
use App\Modules\Dialysis\Http\Requests\StoreDialysisPrescriptionRequest;
use App\Modules\Dialysis\Http\Requests\UpdateDialysisPrescriptionRequest;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Services\DialysisPrescriptionFinalizeService;
use App\Modules\Dialysis\Services\DialysisPrescriptionSearchService;
use App\Modules\Dialysis\Services\DialysisPrescriptionService;
use App\Modules\Dialysis\Services\DialysisPrescriptionSummaryService;
use App\Modules\Dialysis\Services\DialysisPrescriptionVersionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DialysisPrescriptionController extends Controller
{
    public function index(Request $request, Patient $patient, DialysisPrescriptionSearchService $search, DialysisPrescriptionSummaryService $summary): View
    {
        $this->authorize('viewAny', DialysisPrescription::class);
        $this->ensurePatientUnit($patient);

        return view('pages.dialysis.prescriptions.index', ['patient' => $patient, 'prescriptions' => $search->prescriptions($patient, $request->all()), 'summary' => $summary->patientSummary($patient->id), 'statuses' => DialysisPrescriptionStatus::cases()]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', DialysisPrescription::class);
        $this->ensurePatientUnit($patient);

        return view('pages.dialysis.prescriptions.create', $this->form($patient, new DialysisPrescription(['session_duration_minutes' => 240, 'blood_flow_rate' => 300, 'dialysate_flow_rate' => 500, 'sodium' => 138, 'potassium' => 2, 'calcium' => 3, 'bicarbonate' => 32, 'dialysate_temperature' => 36.5, 'anticoagulation_type' => DialysisPrescriptionAnticoagulationType::UnfractionatedHeparin->value, 'valid_from' => today()])));
    }

    public function store(StoreDialysisPrescriptionRequest $request, Patient $patient, DialysisPrescriptionService $service): RedirectResponse
    {
        $this->ensurePatientUnit($patient);
        $prescription = $service->create($patient, $request->validated(), $request->user(), $request);

        return redirect()->route('dialysis.patients.prescriptions.show', [$patient, $prescription])->with('success', 'Prescrição dialítica criada como rascunho.');
    }

    public function show(Patient $patient, DialysisPrescription $prescription): View
    {
        $this->authorize('view', $prescription);
        $this->ensureOwnership($patient, $prescription);

        return view('pages.dialysis.prescriptions.show', ['patient' => $patient, 'prescription' => $prescription->load(['sessionApplications.session', 'finalizedBy'])]);
    }

    public function edit(Patient $patient, DialysisPrescription $prescription): View
    {
        $this->authorize('update', $prescription);
        $this->ensureOwnership($patient, $prescription);

        return view('pages.dialysis.prescriptions.edit', $this->form($patient, $prescription));
    }

    public function update(UpdateDialysisPrescriptionRequest $request, Patient $patient, DialysisPrescription $prescription, DialysisPrescriptionService $service): RedirectResponse
    {
        $this->ensureOwnership($patient, $prescription);
        $service->update($prescription, $request->validated(), $request->user(), $request);

        return redirect()->route('dialysis.patients.prescriptions.show', [$patient, $prescription])->with('success', 'Prescrição atualizada.');
    }

    public function finalize(FinalizeDialysisPrescriptionRequest $request, Patient $patient, DialysisPrescription $prescription, DialysisPrescriptionFinalizeService $service): RedirectResponse
    {
        $this->ensureOwnership($patient, $prescription);
        $service->finalize($prescription, $request->user(), $request);

        return back()->with('success', 'Prescrição finalizada e definida como atual.');
    }

    public function cancel(CancelDialysisPrescriptionRequest $request, Patient $patient, DialysisPrescription $prescription, DialysisPrescriptionService $service): RedirectResponse
    {
        $this->ensureOwnership($patient, $prescription);
        $service->cancel($prescription, $request->validated('cancellation_reason'), $request->user(), $request);

        return back()->with('warning', 'Prescrição cancelada.');
    }

    public function newVersion(CreateDialysisPrescriptionVersionRequest $request, Patient $patient, DialysisPrescription $prescription, DialysisPrescriptionVersionService $service): RedirectResponse
    {
        $this->ensureOwnership($patient, $prescription);
        $new = $service->newVersion($prescription, $request->validated(), $request->user(), $request);

        return redirect()->route('dialysis.patients.prescriptions.edit', [$patient, $new])->with('success', 'Nova versão criada como rascunho.');
    }

    private function form(Patient $patient, DialysisPrescription $prescription): array
    {
        return ['patient' => $patient, 'prescription' => $prescription, 'anticoagulationTypes' => DialysisPrescriptionAnticoagulationType::cases(), 'statuses' => DialysisPrescriptionStatus::cases()];
    }

    private function ensureOwnership(Patient $patient, DialysisPrescription $prescription): void
    {
        abort_unless($patient->id === $prescription->patient_id, 404);
        $this->ensurePatientUnit($patient);
    }

    private function ensurePatientUnit(Patient $patient): void
    {
        abort_unless(! session('current_unit_id') || (int) $patient->unit_id === (int) session('current_unit_id'), 403);
    }
}
