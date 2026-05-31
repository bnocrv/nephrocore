<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionStatus;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Clinical\Http\Requests\StorePatientClinicalConditionRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientClinicalConditionRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientClinicalCondition;
use App\Modules\Clinical\Services\PatientClinicalConditionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientClinicalConditionController extends Controller
{
    public function index(Request $request, Patient $patient): View
    {
        $this->authorize('viewAny', [PatientClinicalCondition::class, $patient]);

        $conditions = $patient->clinicalConditions()
            ->with('createdBy')
            ->when($request->search, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('cid10_code', 'like', "%{$search}%")))
            ->when($request->condition_type, fn ($query, string $type) => $query->where('condition_type', $type))
            ->when($request->status, fn ($query, string $status) => $query->where('status', $status))
            ->when($request->severity, fn ($query, string $severity) => $query->where('severity', $severity))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('pages.clinical.patients.conditions.index', $this->formData($patient) + [
            'conditions' => $conditions,
            'filters' => $request->only(['search', 'condition_type', 'status', 'severity']),
            'metrics' => [
                'active' => $patient->activeClinicalConditions()->count(),
                'chronic' => $patient->activeClinicalConditions()->chronic()->count(),
                'alerts' => $patient->activeClinicalConditions()->requiringAlert()->count(),
                'isolation' => $patient->activeClinicalConditions()->requiringIsolation()->count(),
            ],
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientClinicalCondition::class, $patient]);

        return view('pages.clinical.patients.conditions.create', $this->formData($patient, new PatientClinicalCondition()));
    }

    public function store(StorePatientClinicalConditionRequest $request, Patient $patient, PatientClinicalConditionService $service): RedirectResponse
    {
        $this->authorize('create', [PatientClinicalCondition::class, $patient]);
        $condition = $service->create($patient, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.conditions.show', [$patient, $condition])->with('success', 'Condição clínica registrada.');
    }

    public function show(Patient $patient, PatientClinicalCondition $condition): View
    {
        $this->assertPatient($patient, $condition);
        $this->authorize('view', $condition);

        return view('pages.clinical.patients.conditions.show', ['patient' => $patient, 'condition' => $condition->load('createdBy', 'updatedBy')]);
    }

    public function edit(Patient $patient, PatientClinicalCondition $condition): View
    {
        $this->assertPatient($patient, $condition);
        $this->authorize('update', $condition);

        return view('pages.clinical.patients.conditions.edit', $this->formData($patient, $condition));
    }

    public function update(UpdatePatientClinicalConditionRequest $request, Patient $patient, PatientClinicalCondition $condition, PatientClinicalConditionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $condition);
        $this->authorize('update', $condition);
        $service->update($condition, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.conditions.show', [$patient, $condition])->with('success', 'Condição clínica atualizada.');
    }

    public function resolve(Request $request, Patient $patient, PatientClinicalCondition $condition, PatientClinicalConditionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $condition);
        $this->authorize('resolve', $condition);
        $service->resolve($condition, $request->user(), $request);

        return back()->with('success', 'Condição marcada como resolvida.');
    }

    public function deactivate(Request $request, Patient $patient, PatientClinicalCondition $condition, PatientClinicalConditionService $service): RedirectResponse
    {
        $this->assertPatient($patient, $condition);
        $this->authorize('update', $condition);
        $service->deactivate($condition, $request->user(), $request);

        return back()->with('warning', 'Condição inativada.');
    }

    private function formData(Patient $patient, ?PatientClinicalCondition $condition = null): array
    {
        return ['patient' => $patient, 'condition' => $condition, 'types' => ClinicalConditionType::cases(), 'statuses' => ClinicalConditionStatus::cases(), 'severities' => ClinicalConditionSeverity::cases()];
    }

    private function assertPatient(Patient $patient, PatientClinicalCondition $condition): void
    {
        abort_unless((int) $condition->patient_id === (int) $patient->id, 404);
    }

    private function validated(StorePatientClinicalConditionRequest $request): array
    {
        $data = $request->validated();
        foreach (['is_chronic', 'is_contagious', 'requires_isolation', 'requires_alert', 'controlled', 'under_treatment'] as $field) {
            $data[$field] = $request->boolean($field);
        }

        return $data;
    }
}
