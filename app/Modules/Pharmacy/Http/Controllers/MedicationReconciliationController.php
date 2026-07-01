<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Pharmacy\Http\Requests\StoreMedicationReconciliationRequest;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use App\Modules\Pharmacy\Services\MedicationReconciliationService;
use App\Modules\Pharmacy\Services\PharmacySearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicationReconciliationController extends Controller
{
    public function index(Request $r, PharmacySearchService $s): View
    {
        $this->authorize('viewAny', PharmacyMedicationReconciliation::class);

        return view('pages.pharmacy.reconciliations.index', ['reconciliations' => $s->reconciliations($r->all())]);
    }

    public function create(): View
    {
        $this->authorize('create', PharmacyMedicationReconciliation::class);

        return view('pages.pharmacy.reconciliations.create', ['patients' => Patient::query()->forCurrentUnit()->orderBy('full_name')->get()]);
    }

    public function store(StoreMedicationReconciliationRequest $r, MedicationReconciliationService $s): RedirectResponse
    {
        $patient = Patient::query()->findOrFail($r->integer('patient_id'));
        $m = $s->create($patient, $r->validated(), $r->user(), $r);

        return redirect()->route('pharmacy.reconciliations.show', $m)->with('success', 'Conciliação criada.');
    }

    public function show(PharmacyMedicationReconciliation $reconciliation): View
    {
        $this->authorize('view', $reconciliation);

        return view('pages.pharmacy.reconciliations.show', ['reconciliation' => $reconciliation->load('patient')]);
    }

    public function edit(PharmacyMedicationReconciliation $reconciliation): View
    {
        $this->authorize('update', $reconciliation);

        return view('pages.pharmacy.reconciliations.edit', ['reconciliation' => $reconciliation]);
    }

    public function update(StoreMedicationReconciliationRequest $r, PharmacyMedicationReconciliation $reconciliation, MedicationReconciliationService $s): RedirectResponse
    {
        $this->authorize('update', $reconciliation);
        $s->update($reconciliation, $r->validated(), $r->user(), $r);

        return back()->with('success', 'Conciliação atualizada.');
    }

    public function complete(Request $r, PharmacyMedicationReconciliation $reconciliation, MedicationReconciliationService $s): RedirectResponse
    {
        $this->authorize('complete', $reconciliation);
        $s->complete($reconciliation, $r->user(), $r);

        return back()->with('success', 'Conciliação concluída.');
    }
}
