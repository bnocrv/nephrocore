<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Enums\PatientInsuranceStatus;
use App\Modules\Billing\Enums\RelationshipType;
use App\Modules\Billing\Http\Requests\StorePatientInsuranceRequest;
use App\Modules\Billing\Http\Requests\UpdatePatientInsuranceRequest;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Billing\Services\CoverageValidationService;
use App\Modules\Billing\Services\PatientInsuranceService;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientInsuranceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PatientInsurance::class);
        $patientInsurances = PatientInsurance::query()->with('patient', 'provider', 'plan')->latest()->paginate(12)->withQueryString();

        return view('pages.billing.patient-insurances.index', compact('patientInsurances'));
    }

    public function create(): View
    {
        $this->authorize('create', PatientInsurance::class);

        return view('pages.billing.patient-insurances.create', $this->formData(new PatientInsurance));
    }

    public function store(StorePatientInsuranceRequest $request, PatientInsuranceService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['unit_id'] ??= Patient::query()->findOrFail($data['patient_id'])->unit_id ?: session('current_unit_id');
        $insurance = $service->create($data + ['active' => $request->boolean('active', true), 'is_primary' => $request->boolean('is_primary')], $request->user());

        return redirect()->route('billing.patient-insurances.show', $insurance)->with('success', 'Convênio vinculado ao paciente.');
    }

    public function show(PatientInsurance $patientInsurance, CoverageValidationService $coverage): View
    {
        $this->authorize('view', $patientInsurance);

        return view('pages.billing.patient-insurances.show', ['patientInsurance' => $patientInsurance->load('patient', 'provider', 'plan'), 'coverage' => $coverage->validateEligibility($patientInsurance)]);
    }

    public function edit(PatientInsurance $patientInsurance): View
    {
        $this->authorize('update', $patientInsurance);

        return view('pages.billing.patient-insurances.edit', $this->formData($patientInsurance));
    }

    public function update(UpdatePatientInsuranceRequest $request, PatientInsurance $patientInsurance, PatientInsuranceService $service): RedirectResponse
    {
        $service->update($patientInsurance, $request->validated() + ['active' => $request->boolean('active'), 'is_primary' => $request->boolean('is_primary')], $request->user());

        return redirect()->route('billing.patient-insurances.show', $patientInsurance)->with('success', 'Vínculo atualizado.');
    }

    public function activate(Request $request, PatientInsurance $patientInsurance, PatientInsuranceService $service): RedirectResponse
    {
        $this->authorize('activate', $patientInsurance);
        $service->setActive($patientInsurance, true, $request->user());

        return back()->with('success', 'Vínculo ativado.');
    }

    public function deactivate(Request $request, PatientInsurance $patientInsurance, PatientInsuranceService $service): RedirectResponse
    {
        $this->authorize('deactivate', $patientInsurance);
        $service->setActive($patientInsurance, false, $request->user());

        return back()->with('warning', 'Vínculo desativado.');
    }

    public function setPrimary(Request $request, PatientInsurance $patientInsurance, PatientInsuranceService $service): RedirectResponse
    {
        $this->authorize('update', $patientInsurance);
        $service->setPrimary($patientInsurance, $request->user());

        return back()->with('success', 'Convênio principal atualizado.');
    }

    private function formData(PatientInsurance $patientInsurance): array
    {
        return ['patientInsurance' => $patientInsurance, 'patients' => Patient::query()->orderBy('full_name')->get(), 'providers' => InsuranceProvider::query()->active()->orderBy('legal_name')->get(), 'plans' => InsurancePlan::query()->active()->orderBy('name')->get(), 'statuses' => PatientInsuranceStatus::cases(), 'relationships' => RelationshipType::cases()];
    }
}
