<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryConsumptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventorySessionConsumptionController extends Controller
{
    public function store(Request $request, HemodialysisSession $session, InventoryConsumptionService $consumption): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory_movements.exit'), 403);
        abort_unless($request->user()->isMaster() || (int) session('current_unit_id') === (int) $session->unit_id, 403);
        $data = $request->validate(['item_id' => ['required', 'integer', 'exists:inventory_items,id'], 'batch_id' => ['nullable', 'integer', 'exists:inventory_batches,id'], 'location_id' => ['nullable', 'integer', 'exists:inventory_locations,id'], 'quantity' => ['required', 'numeric', 'min:0.001'], 'reason' => ['nullable', 'string'], 'override_expired' => ['boolean']]);
        $consumption->consumeForSession($session, InventoryItem::query()->findOrFail($data['item_id']), (float) $data['quantity'], $request->user(), $data, $request);

        return back()->with('success', 'Consumo da sessão registrado.');
    }
}
