<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pharmacy\Http\Requests\StorePharmacyDispensationItemRequest;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyDispensationItem;
use App\Modules\Pharmacy\Services\PharmacyDispensationItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PharmacyDispensationItemController extends Controller
{
    public function store(StorePharmacyDispensationItemRequest $r, PharmacyDispensation $dispensation, PharmacyDispensationItemService $s): RedirectResponse
    {
        $s->add($dispensation, $r->validated(), $r->user(), $r);

        return back()->with('success', 'Item adicionado.');
    }

    public function return(Request $r, PharmacyDispensation $dispensation, PharmacyDispensationItem $item, PharmacyDispensationItemService $s): RedirectResponse
    {
        abort_unless((int) $item->dispensation_id === (int) $dispensation->id, 404);
        abort_unless($r->user()->hasPermission('pharmacy_dispensations.dispense'), 403);
        $s->return($item, (float) $r->input('quantity', $item->quantity), $r->user(), $r);

        return back()->with('success', 'Devolução registrada.');
    }

    public function waste(Request $r, PharmacyDispensation $dispensation, PharmacyDispensationItem $item, PharmacyDispensationItemService $s): RedirectResponse
    {
        abort_unless((int) $item->dispensation_id === (int) $dispensation->id, 404);
        abort_unless($r->user()->hasPermission('pharmacy_dispensations.dispense'), 403);
        $s->waste($item, (float) $r->input('quantity', $item->quantity), $r->string('reason')->toString(), $r->user(), $r);

        return back()->with('success', 'Perda/descarte registrada.');
    }
}
