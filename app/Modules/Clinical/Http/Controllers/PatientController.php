<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\BloodType;
use App\Modules\Clinical\Enums\MaritalStatus;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Enums\RhFactor;
use App\Modules\Clinical\Http\Requests\StorePatientRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ClinicalProfileSummaryService;
use App\Modules\Clinical\Services\PatientClinicalSummaryService;
use App\Modules\Clinical\Services\PatientSearchService;
use App\Modules\Clinical\Services\PatientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request, PatientSearchService $search): View
    {
        $this->authorize('viewAny', Patient::class);

        return view('pages.clinical.patients.index', [
            'patients' => $search->search($request->user(), $request->all()),
            'metrics' => $search->metrics($request->user()),
            'filters' => $request->only(['search', 'status', 'gender', 'unit_id', 'age_range', 'sort', 'direction']),
            'statuses' => PatientStatus::cases(),
            'genders' => PatientGender::cases(),
            'units' => $request->user()?->isMaster()
                ? Unit::query()->orderBy('name')->get()
                : Unit::query()->whereKey(session('current_unit_id'))->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Patient::class);

        return view('pages.clinical.patients.create', $this->formData(new Patient));
    }

    public function store(StorePatientRequest $request, PatientService $patients): RedirectResponse
    {
        $patient = $patients->create($this->dataWithUnit($request), $request->user(), $request);

        return redirect()->route('clinical.patients.show', $patient)->with('success', 'Paciente cadastrado com matrícula enterprise.');
    }

    public function show(Patient $patient, PatientClinicalSummaryService $summary, ClinicalProfileSummaryService $clinicalProfile): View
    {
        $this->authorize('view', $patient);

        return view('pages.clinical.patients.show', [
            'patient' => $patient->load('unit', 'createdBy', 'updatedBy', 'portalAccount'),
            'clinicalSummary' => $summary->summary($patient, request()->user()),
            'clinicalProfile' => $clinicalProfile->forPatient($patient),
        ]);
    }

    public function edit(Patient $patient): View
    {
        $this->authorize('update', $patient);

        return view('pages.clinical.patients.edit', $this->formData($patient));
    }

    public function update(UpdatePatientRequest $request, Patient $patient, PatientService $patients): RedirectResponse
    {
        $this->authorize('update', $patient);

        $patients->update($patient, $this->dataWithUnit($request, $patient->unit_id), $request->user(), $request);

        return redirect()->route('clinical.patients.show', $patient)->with('success', 'Paciente atualizado com segurança.');
    }

    public function activate(Request $request, Patient $patient, PatientService $patients): RedirectResponse
    {
        $this->authorize('activate', $patient);
        $patients->activate($patient, $request->user(), $request);

        return back()->with('success', 'Paciente ativado.');
    }

    public function deactivate(Request $request, Patient $patient, PatientService $patients): RedirectResponse
    {
        $this->authorize('deactivate', $patient);
        $patients->deactivate($patient, $request->user(), $request);

        return back()->with('warning', 'Paciente desativado.');
    }

    public function transfer(Request $request, Patient $patient, PatientService $patients): RedirectResponse
    {
        $this->authorize('transfer', $patient);
        $validated = $request->validate(['unit_id' => ['required', 'integer', 'exists:units,id']]);
        $unit = Unit::query()->active()->findOrFail($validated['unit_id']);

        abort_if((int) $unit->id === (int) $patient->unit_id, 422, 'A unidade de destino deve ser diferente da unidade atual.');
        abort_unless(
            $request->user()?->isMaster() || $request->user()?->activeUnits()->where('units.id', $unit->id)->exists(),
            403,
            'Usuário sem vínculo ativo com a unidade de destino.'
        );

        $patients->transfer($patient, (int) $validated['unit_id'], $request->user(), $request);

        return back()->with('warning', 'Paciente transferido.');
    }

    public function markDeceased(Request $request, Patient $patient, PatientService $patients): RedirectResponse
    {
        $this->authorize('markDeceased', $patient);
        $patients->markDeceased($patient, $request->user(), $request);

        return back()->with('warning', 'Óbito registrado para o paciente.');
    }

    private function formData(Patient $patient): array
    {
        return [
            'patient' => $patient,
            'statuses' => PatientStatus::cases(),
            'genders' => PatientGender::cases(),
            'maritalStatuses' => MaritalStatus::cases(),
            'bloodTypes' => BloodType::cases(),
            'rhFactors' => RhFactor::cases(),
            'units' => request()->user()?->isMaster()
                ? Unit::query()->orderBy('name')->get()
                : Unit::query()->whereKey(session('current_unit_id'))->orderBy('name')->get(),
        ];
    }

    private function dataWithUnit(StorePatientRequest $request, ?int $currentPatientUnitId = null): array
    {
        $data = $request->validated();
        $data['unit_id'] = match (true) {
            $request->user()?->isMaster() && isset($data['unit_id']) => $data['unit_id'],
            $currentPatientUnitId !== null => $currentPatientUnitId,
            default => session('current_unit_id') ?? Unit::query()->value('id'),
        };

        return $data;
    }
}
