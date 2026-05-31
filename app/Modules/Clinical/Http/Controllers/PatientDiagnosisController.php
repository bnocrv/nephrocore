<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\DiagnosisChronicity;
use App\Modules\Clinical\Enums\DiagnosisSeverity;
use App\Modules\Clinical\Enums\DiagnosisStatus;
use App\Modules\Clinical\Enums\DiagnosisType;
use App\Modules\Clinical\Enums\DiagnosticCodeSystem;
use App\Modules\Clinical\Http\Requests\ConfirmPatientDiagnosisRequest;
use App\Modules\Clinical\Http\Requests\ResolvePatientDiagnosisRequest;
use App\Modules\Clinical\Http\Requests\RuleOutPatientDiagnosisRequest;
use App\Modules\Clinical\Http\Requests\SetPrimaryPatientDiagnosisRequest;
use App\Modules\Clinical\Http\Requests\StorePatientDiagnosisRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientDiagnosisRequest;
use App\Modules\Clinical\Models\DiagnosticCodeReference;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDiagnosis;
use App\Modules\Clinical\Services\PatientDiagnosisClinicalSummaryService;
use App\Modules\Clinical\Services\PatientDiagnosisSearchService;
use App\Modules\Clinical\Services\PatientDiagnosisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientDiagnosisController extends Controller
{
    public function index(Request $request, Patient $patient, PatientDiagnosisSearchService $search, PatientDiagnosisClinicalSummaryService $summary): View
    {
        $this->authorize('viewAny', [PatientDiagnosis::class, $patient]);

        return view('pages.clinical.patients.diagnoses.index', $this->data($patient) + [
            'diagnoses' => $search->search($patient, $request->only(['search', 'status', 'diagnosis_type', 'severity', 'chronicity', 'code_system', 'nephrology'])),
            'summary' => $summary->summary($patient),
            'filters' => $request->only(['search', 'status', 'diagnosis_type', 'severity', 'chronicity', 'code_system', 'nephrology']),
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientDiagnosis::class, $patient]);
        return view('pages.clinical.patients.diagnoses.create', $this->data($patient, new PatientDiagnosis()));
    }

    public function store(StorePatientDiagnosisRequest $request, Patient $patient, PatientDiagnosisService $service): RedirectResponse
    {
        $this->authorize('create', [PatientDiagnosis::class, $patient]);
        $diagnosis = $service->create($patient, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.diagnoses.show', [$patient, $diagnosis])->with('success', 'Diagnóstico registrado.');
    }

    public function show(Patient $patient, PatientDiagnosis $diagnosis): View
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('view', $diagnosis);

        return view('pages.clinical.patients.diagnoses.show', ['patient' => $patient, 'diagnosis' => $diagnosis->load('createdBy', 'updatedBy', 'diagnosticCodeReference', 'soapNote', 'medicalRecord', 'clinicalCondition')]);
    }

    public function edit(Patient $patient, PatientDiagnosis $diagnosis): View
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('update', $diagnosis);

        return view('pages.clinical.patients.diagnoses.edit', $this->data($patient, $diagnosis));
    }

    public function update(UpdatePatientDiagnosisRequest $request, Patient $patient, PatientDiagnosis $diagnosis, PatientDiagnosisService $service): RedirectResponse
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('update', $diagnosis);
        $service->update($diagnosis, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.diagnoses.show', [$patient, $diagnosis])->with('success', 'Diagnóstico atualizado.');
    }

    public function confirm(ConfirmPatientDiagnosisRequest $request, Patient $patient, PatientDiagnosis $diagnosis, PatientDiagnosisService $service): RedirectResponse
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('confirm', $diagnosis);
        $service->confirm($diagnosis, $request->user(), $request);

        return back()->with('success', 'Diagnóstico confirmado.');
    }

    public function ruleOut(RuleOutPatientDiagnosisRequest $request, Patient $patient, PatientDiagnosis $diagnosis, PatientDiagnosisService $service): RedirectResponse
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('ruleOut', $diagnosis);
        $service->ruleOut($diagnosis, $request->user(), $request);

        return back()->with('warning', 'Diagnóstico descartado.');
    }

    public function resolve(ResolvePatientDiagnosisRequest $request, Patient $patient, PatientDiagnosis $diagnosis, PatientDiagnosisService $service): RedirectResponse
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('resolve', $diagnosis);
        $service->resolve($diagnosis, $request->user(), $request);

        return back()->with('success', 'Diagnóstico resolvido.');
    }

    public function setPrimary(SetPrimaryPatientDiagnosisRequest $request, Patient $patient, PatientDiagnosis $diagnosis, PatientDiagnosisService $service): RedirectResponse
    {
        $this->assertPatient($patient, $diagnosis);
        $this->authorize('setPrimary', $diagnosis);
        $service->setPrimary($diagnosis, $request->user(), $request);

        return back()->with('success', 'Diagnóstico principal atualizado.');
    }

    private function data(Patient $patient, ?PatientDiagnosis $diagnosis = null): array
    {
        return [
            'patient' => $patient,
            'diagnosis' => $diagnosis,
            'systems' => DiagnosticCodeSystem::cases(),
            'types' => DiagnosisType::cases(),
            'statuses' => DiagnosisStatus::cases(),
            'severities' => DiagnosisSeverity::cases(),
            'chronicities' => DiagnosisChronicity::cases(),
            'references' => DiagnosticCodeReference::query()->active()->orderBy('code_system')->orderBy('code')->limit(80)->get(),
            'soapNotes' => $patient->medicalSoapNotes()->latest()->limit(20)->get(),
            'conditions' => $patient->clinicalConditions()->active()->latest()->limit(30)->get(),
        ];
    }

    private function validated(StorePatientDiagnosisRequest $request): array
    {
        $data = $request->validated();
        foreach (['is_primary', 'is_main_nephrology_diagnosis', 'requires_follow_up', 'requires_alert'] as $field) {
            $data[$field] = $request->boolean($field);
        }

        return $data;
    }

    private function assertPatient(Patient $patient, PatientDiagnosis $diagnosis): void
    {
        abort_unless((int) $diagnosis->patient_id === (int) $patient->id, 404);
    }
}
