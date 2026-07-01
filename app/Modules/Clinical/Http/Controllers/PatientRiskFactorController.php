<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Enums\RiskSeverity;
use App\Modules\Clinical\Http\Requests\StorePatientRiskFactorRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientRiskFactorRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientRiskFactor;
use App\Modules\Clinical\Services\PatientRiskFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientRiskFactorController extends Controller
{
    public function index(Request $request, Patient $patient): View
    {
        $this->authorize('viewAny', [PatientRiskFactor::class, $patient]);
        $riskFactors = $patient->riskFactors()
            ->when($request->search, fn ($query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($request->risk_factor_type, fn ($query, string $type) => $query->where('risk_factor_type', $type))
            ->when($request->severity, fn ($query, string $severity) => $query->where('severity', $severity))
            ->when($request->status === 'active', fn ($query) => $query->where('active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('active', false))
            ->latest()->paginate(12)->withQueryString();

        return view('pages.clinical.patients.risk-factors.index', $this->formData($patient) + [
            'riskFactors' => $riskFactors,
            'filters' => $request->only(['search', 'risk_factor_type', 'severity', 'status']),
            'metrics' => ['active' => $patient->activeRiskFactors()->count(), 'elevated' => $patient->activeRiskFactors()->requiringAlert()->count(), 'critical' => $patient->activeRiskFactors()->critical()->count()],
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientRiskFactor::class, $patient]);

        return view('pages.clinical.patients.risk-factors.create', $this->formData($patient, new PatientRiskFactor));
    }

    public function store(StorePatientRiskFactorRequest $request, Patient $patient, PatientRiskFactorService $service): RedirectResponse
    {
        $this->authorize('create', [PatientRiskFactor::class, $patient]);
        $riskFactor = $service->create($patient, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.risk-factors.show', [$patient, $riskFactor])->with('success', 'Fator de risco registrado.');
    }

    public function show(Patient $patient, PatientRiskFactor $riskFactor): View
    {
        $this->assertPatient($patient, $riskFactor);
        $this->authorize('view', $riskFactor);

        return view('pages.clinical.patients.risk-factors.show', ['patient' => $patient, 'riskFactor' => $riskFactor->load('createdBy', 'updatedBy')]);
    }

    public function edit(Patient $patient, PatientRiskFactor $riskFactor): View
    {
        $this->assertPatient($patient, $riskFactor);
        $this->authorize('update', $riskFactor);

        return view('pages.clinical.patients.risk-factors.edit', $this->formData($patient, $riskFactor));
    }

    public function update(UpdatePatientRiskFactorRequest $request, Patient $patient, PatientRiskFactor $riskFactor, PatientRiskFactorService $service): RedirectResponse
    {
        $this->assertPatient($patient, $riskFactor);
        $this->authorize('update', $riskFactor);
        $service->update($riskFactor, $this->validated($request), $request->user(), $request);

        return redirect()->route('clinical.patients.risk-factors.show', [$patient, $riskFactor])->with('success', 'Fator de risco atualizado.');
    }

    public function deactivate(Request $request, Patient $patient, PatientRiskFactor $riskFactor, PatientRiskFactorService $service): RedirectResponse
    {
        $this->assertPatient($patient, $riskFactor);
        $this->authorize('update', $riskFactor);
        $service->deactivate($riskFactor, $request->user(), $request);

        return back()->with('warning', 'Fator de risco inativado.');
    }

    private function formData(Patient $patient, ?PatientRiskFactor $riskFactor = null): array
    {
        return ['patient' => $patient, 'riskFactor' => $riskFactor, 'types' => RiskFactorType::cases(), 'severities' => RiskSeverity::cases()];
    }

    private function assertPatient(Patient $patient, PatientRiskFactor $riskFactor): void
    {
        abort_unless((int) $riskFactor->patient_id === (int) $patient->id, 404);
    }

    private function validated(StorePatientRiskFactorRequest $request): array
    {
        $data = $request->validated();
        $data['active'] = $request->boolean('active');

        return $data;
    }
}
