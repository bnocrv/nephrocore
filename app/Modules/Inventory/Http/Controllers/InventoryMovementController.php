<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\StoreInventoryMovementRequest;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryMovementService;
use App\Modules\Inventory\Services\InventorySearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryMovementController extends Controller
{
    public function index(Request $request, InventorySearchService $search): View
    {
        abort_unless($request->user()->hasPermission('inventory_movements.view') || $request->user()->hasPermission('inventory.view'), 403);

        return view('pages.inventory.movements.index', ['movements' => $search->movements($request->all())]);
    }

    public function entry(StoreInventoryMovementRequest $request, InventoryMovementService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory_movements.entry'), 403);
        $service->entry(InventoryItem::findOrFail($request->validated('item_id')), $request->validated() + ['unit_id' => session('current_unit_id')], $request->user(), $request);

        return back()->with('success', 'Entrada registrada.');
    }

    public function exit(StoreInventoryMovementRequest $request, InventoryMovementService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory_movements.exit'), 403);
        $service->exit(InventoryItem::findOrFail($request->validated('item_id')), $request->validated() + ['unit_id' => session('current_unit_id')], $request->user(), $request);

        return back()->with('success', 'Saída registrada.');
    }

    public function adjustment(StoreInventoryMovementRequest $request, InventoryMovementService $service): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('inventory_movements.adjust'), 403);
        $service->adjustment(InventoryItem::findOrFail($request->validated('item_id')), $request->validated() + ['unit_id' => session('current_unit_id')], $request->user(), $request);

        return back()->with('success', 'Ajuste registrado.');
    }
}
