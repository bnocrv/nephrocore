<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use App\Modules\Clinical\Http\Requests\StorePatientAllergyRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientAllergyRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Services\PatientAllergyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientAllergyController extends Controller
{
    public function index(Request $request, Patient $patient): View
    {
        $this->authorize('viewAny', [PatientAllergy::class, $patient]);
        $allergies = $patient->allergies()
            ->when($request->search, fn ($query, string $search) => $query->where('allergen', 'like', "%{$search}%"))
            ->when($request->allergy_type, fn ($query, string $type) => $query->where('allergy_type', $type))
            ->when($request->severity, fn ($query, string $severity) => $query->where('severity', $severity))
            ->when($request->status === 'active', fn ($query) => $query->where('active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('active', false))
            ->latest()->paginate(12)->withQueryString();

        return view('pages.clinical.patients.allergies.index', $this->formData($patient) + [
            'allergies' => $allergies,
            'filters' => $request->only(['search', 'allergy_type', 'severity', 'status']),
            'metrics' => ['active' => $patient->activeAllergies()->count(), 'critical' => $patient->activeAllergies()->critical()->count(), 'alerts' => $patient->activeAllergies()->requiringAlert()->count()],
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientAllergy::class, $patient]);

        return view('pages.clinical.patients.allergies.create', $this->formData($patient, new PatientAllergy));
    }

    public function store(StorePatientAllergyRequest $request, Patient $patient, PatientAllergyService $service): RedirectResponse
    {
        $this->authorize('create', [PatientAllergy::class, $patient]);
        $allergy = $service->create($patient, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.allergies.show', [$patient, $allergy])->with('success', 'Alergia registrada.');
    }

    public function show(Patient $patient, PatientAllergy $allergy): View
    {
        $this->assertPatient($patient, $allergy);
        $this->authorize('view', $allergy);

        return view('pages.clinical.patients.allergies.show', ['patient' => $patient, 'allergy' => $allergy->load('createdBy', 'updatedBy')]);
    }

    public function edit(Patient $patient, PatientAllergy $allergy): View
    {
        $this->assertPatient($patient, $allergy);
        $this->authorize('update', $allergy);

        return view('pages.clinical.patients.allergies.edit', $this->formData($patient, $allergy));
    }

    public function update(UpdatePatientAllergyRequest $request, Patient $patient, PatientAllergy $allergy, PatientAllergyService $service): RedirectResponse
    {
        $this->assertPatient($patient, $allergy);
        $this->authorize('update', $allergy);
        $service->update($allergy, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.allergies.show', [$patient, $allergy])->with('success', 'Alergia atualizada.');
    }

    public function deactivate(Request $request, Patient $patient, PatientAllergy $allergy, PatientAllergyService $service): RedirectResponse
    {
        $this->assertPatient($patient, $allergy);
        $this->authorize('update', $allergy);
        $service->deactivate($allergy, $request->user(), $request);

        return back()->with('warning', 'Alergia inativada.');
    }

    private function formData(Patient $patient, ?PatientAllergy $allergy = null): array
    {
        return ['patient' => $patient, 'allergy' => $allergy, 'types' => AllergyType::cases(), 'severities' => AllergySeverity::cases()];
    }

    private function assertPatient(Patient $patient, PatientAllergy $allergy): void
    {
        abort_unless((int) $allergy->patient_id === (int) $patient->id, 404);
    }

    private function validated(StorePatientAllergyRequest $request): array
    {
        $data = $request->validated();
        foreach (['active', 'confirmed', 'requires_alert'] as $field) {
            $data[$field] = $request->boolean($field);
        }

        return $data;
    }
}
