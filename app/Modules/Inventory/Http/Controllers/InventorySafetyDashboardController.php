<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Services\InventorySafetyDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventorySafetyDashboardController extends Controller
{
    public function __invoke(Request $request, InventorySafetyDashboardService $dashboard): View
    {
        abort_unless($request->user()->hasPermission('inventory_safety.view'), 403);

        return view('pages.inventory.safety.dashboard', $dashboard->dashboard(session('current_unit_id')));
    }

    public function batch(Request $request, InventoryBatch $batch): View
    {
        abort_unless($request->user()->hasPermission('inventory_safety.view') && ($request->user()->isMaster() || (int) session('current_unit_id') === (int) $batch->unit_id), 403);

        return view('pages.inventory.safety.batch', ['batch' => $batch->load(['item', 'traceEvents', 'recallItems.recall', 'safetyBlocks', 'disposalRecords.movement']), 'blocks' => $batch->safetyBlocks()->latest()->get()]);
    }
}
