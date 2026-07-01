<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Pharmacy\Http\Requests\StorePharmacyDispensationRequest;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Services\PharmacyDispensationService;
use App\Modules\Pharmacy\Services\PharmacySearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyDispensationController extends Controller
{
    public function index(Request $r, PharmacySearchService $s): View
    {
        $this->authorize('viewAny', PharmacyDispensation::class);

        return view('pages.pharmacy.dispensations.index', ['dispensations' => $s->dispensations($r->all())]);
    }

    public function create(): View
    {
        $this->authorize('create', PharmacyDispensation::class);

        return view('pages.pharmacy.dispensations.create', ['patients' => Patient::query()->forCurrentUnit()->orderBy('full_name')->get(), 'items' => InventoryItem::query()->forCurrentUnit()->where('medication', true)->active()->orderBy('name')->get()]);
    }

    public function store(StorePharmacyDispensationRequest $r, PharmacyDispensationService $s): RedirectResponse
    {
        $d = $s->create($r->validated() + ['unit_id' => session('current_unit_id')], $r->user(), $r);

        return redirect()->route('pharmacy.dispensations.show', $d)->with('success', 'Dispensação criada.');
    }

    public function show(PharmacyDispensation $dispensation): View
    {
        $this->authorize('view', $dispensation);

        return view('pages.pharmacy.dispensations.show', ['dispensation' => $dispensation->load(['patient', 'prescription', 'hemodialysisSession', 'items.inventoryItem', 'items.batch'])]);
    }

    public function separate(Request $r, PharmacyDispensation $dispensation, PharmacyDispensationService $s): RedirectResponse
    {
        $this->authorize('separate', $dispensation);
        $s->separate($dispensation->load('items'), $r->user(), $r);

        return back()->with('success', 'Medicamentos separados.');
    }

    public function dispense(Request $r, PharmacyDispensation $dispensation, PharmacyDispensationService $s): RedirectResponse
    {
        $this->authorize('dispense', $dispensation);
        $s->dispense($dispensation->load('items'), $r->user(), $r);

        return back()->with('success', 'Dispensação realizada.');
    }

    public function deliver(Request $r, PharmacyDispensation $dispensation, PharmacyDispensationService $s): RedirectResponse
    {
        $this->authorize('deliver', $dispensation);
        $s->deliver($dispensation, $r->user(), $r->string('delivered_to')->toString(), $r);

        return back()->with('success', 'Dispensação entregue.');
    }

    public function cancel(Request $r, PharmacyDispensation $dispensation, PharmacyDispensationService $s): RedirectResponse
    {
        $this->authorize('cancel', $dispensation);
        $s->cancel($dispensation, $r->user(), $r->string('reason')->toString(), $r);

        return back()->with('success', 'Dispensação cancelada.');
    }
}
