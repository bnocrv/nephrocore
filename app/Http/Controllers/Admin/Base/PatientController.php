<?php

namespace App\Http\Controllers\Admin\Base;

use App\Http\Controllers\Controller;
use App\Enums\ClinicalAlertType;
use App\Enums\ClinicalEvolutionType;
use App\Enums\PatientTreatmentPhase;
use App\Http\Requests\Clinical\SaveMedicalRecordRequest;
use App\Http\Requests\Clinical\SavePatientRequest;
use App\Http\Requests\Clinical\StoreClinicalAlertRequest;
use App\Http\Requests\Clinical\StoreClinicalEvolutionRequest;
use App\Models\Base\HealthInsuranceProvider;
use App\Models\Base\Patient;
use App\Services\Clinical\ClinicalRecordService;
use App\Services\Clinical\PatientService;
use App\Services\Clinical\PatientTimelineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Patient::class);

        $patients = Patient::query()
            ->with('healthInsurance')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('social_name', 'like', "%{$search}%")
                        ->orWhere('cpf', 'like', "%{$search}%")
                        ->orWhere('medical_record_number', 'like', "%{$search}%");
                });
            })
            ->when($request->string('treatment_phase')->toString(), fn ($query, string $phase) => $query->treatmentPhase($phase))
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->status($status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('patients.index', [
            'patients' => $patients,
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'treatmentPhase' => $request->string('treatment_phase')->toString(),
            'phaseOptions' => PatientTreatmentPhase::options(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Patient::class);

        return view('patients.create', $this->formData(new Patient()));
    }

    public function store(SavePatientRequest $request, PatientService $patientService): RedirectResponse
    {
        $patient = $patientService->create($request->validated(), $request);

        return redirect()->route('admin.base.patients.show', $patient)->with('status', 'Paciente cadastrado com sucesso.');
    }

    public function show(Patient $patient, Request $request, PatientTimelineService $timelineService): View
    {
        $this->authorize('view', $patient);

        $patient->load([
            'healthInsurance',
            'medicalRecord',
            'clinicalEvolutions.professional',
            'clinicalAlerts.creator',
            'exams',
            'prescriptions',
            'dialysisSessions',
        ]);

        return view('patients.show', [
            'patient' => $patient,
            'tab' => $request->string('tab')->toString() ?: 'summary',
            'timeline' => $timelineService->forPatient($patient),
            'phaseOptions' => PatientTreatmentPhase::options(),
            'evolutionTypes' => ClinicalEvolutionType::options(),
            'alertTypes' => ClinicalAlertType::options(),
        ]);
    }

    public function edit(Patient $patient): View
    {
        $this->authorize('update', $patient);

        return view('patients.edit', $this->formData($patient));
    }

    public function update(SavePatientRequest $request, Patient $patient, PatientService $patientService): RedirectResponse
    {
        $this->authorize('update', $patient);

        $patientService->update($patient, $request->validated(), $request);

        return redirect()->route('admin.base.patients.show', $patient)->with('status', 'Paciente atualizado com sucesso.');
    }

    public function destroy(Patient $patient, Request $request, PatientService $patientService): RedirectResponse
    {
        $this->authorize('delete', $patient);

        $patientService->delete($patient, $request);

        return redirect()->route('admin.base.patients.index')->with('status', 'Paciente removido com seguranca.');
    }

    public function updateMedicalRecord(SaveMedicalRecordRequest $request, Patient $patient, ClinicalRecordService $clinicalRecordService): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('clinical_records.manage'), 403);

        $clinicalRecordService->updateMedicalRecord($patient, $request->validated(), $request);

        return redirect()->route('admin.base.patients.show', [$patient, 'tab' => 'record'])->with('status', 'Prontuario atualizado.');
    }

    public function storeEvolution(StoreClinicalEvolutionRequest $request, Patient $patient, ClinicalRecordService $clinicalRecordService): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('clinical_records.manage'), 403);

        $clinicalRecordService->addEvolution($patient, $request->validated(), $request);

        return redirect()->route('admin.base.patients.show', [$patient, 'tab' => 'evolutions'])->with('status', 'Evolucao registrada.');
    }

    public function storeAlert(StoreClinicalAlertRequest $request, Patient $patient, ClinicalRecordService $clinicalRecordService): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('clinical_records.manage'), 403);

        $clinicalRecordService->addAlert($patient, $request->validated(), $request);

        return redirect()->route('admin.base.patients.show', [$patient, 'tab' => 'alerts'])->with('status', 'Alerta clinico registrado.');
    }

    private function formData(Patient $patient): array
    {
        return [
            'patient' => $patient,
            'phaseOptions' => PatientTreatmentPhase::options(),
            'healthInsurances' => HealthInsuranceProvider::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statuses' => [
                'active' => 'Ativo',
                'inactive' => 'Inativo',
                'discharged' => 'Alta',
                'deceased' => 'Obito',
            ],
        ];
    }
}
