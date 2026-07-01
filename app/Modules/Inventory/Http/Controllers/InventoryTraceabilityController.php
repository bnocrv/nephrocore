<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryTraceabilityController extends Controller
{
    public function __invoke(Request $request, AuditLogger $audit): View
    {
        abort_unless($request->user()->hasPermission('inventory_traceability.view'), 403);
        $unitId = session('current_unit_id');
        $audit->info('inventory.traceability_viewed', null, ['unit_id' => $unitId], $request);

        return view('pages.inventory.traceability.index', [
            'batches' => InventoryBatch::query()->with(['item', 'location'])->forCurrentUnit()->latest()->limit(25)->get(),
            'events' => InventoryBatchTraceEvent::query()->with(['batch.item', 'patient'])->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->latest('occurred_at')->limit(30)->get(),
            'recalls' => InventoryBatchRecall::query()->withCount('recallItems')->forCurrentUnit()->open()->latest()->get(),
        ]);
    }
}
