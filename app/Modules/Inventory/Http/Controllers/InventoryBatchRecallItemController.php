<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\StoreInventoryBatchRecallItemRequest;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchRecallItem;
use App\Modules\Inventory\Services\InventoryBatchQuarantineService;
use App\Modules\Inventory\Services\InventoryBatchRecallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryBatchRecallItemController extends Controller
{
    public function store(StoreInventoryBatchRecallItemRequest $request, InventoryBatchRecall $recall, InventoryBatchRecallService $service): RedirectResponse
    {
        $this->authorize('update', $recall);
        $service->addBatch($recall, InventoryBatch::findOrFail($request->validated('batch_id')), $request->user(), $request);

        return back()->with('success', 'Lote vinculado ao recall.');
    }

    public function quarantine(Request $request, InventoryBatchRecallItem $item, InventoryBatchQuarantineService $service): RedirectResponse
    {
        $this->authorize('quarantine', $item->recall);
        $service->quarantine($item->batch, $request->user(), $request->string('reason')->toString() ?: 'Recall '.$item->recall_id);
        $item->update(['status' => 'quarantined', 'quarantined_quantity' => $item->batch->quantity_available, 'updated_by' => $request->user()->id]);

        return back()->with('success', 'Lote em quarentena.');
    }

    public function dispose(Request $request, InventoryBatchRecallItem $item, InventoryBatchQuarantineService $service): RedirectResponse
    {
        $this->authorize('dispose', $item->recall);
        $service->dispose($item->batch, $request->user(), $request->string('reason')->toString() ?: 'Descarte por recall '.$item->recall_id);
        $item->update(['status' => 'disposed', 'disposed_quantity' => $item->affected_quantity, 'updated_by' => $request->user()->id]);

        return back()->with('success', 'Lote descartado.');
    }

    public function release(Request $request, InventoryBatchRecallItem $item, InventoryBatchQuarantineService $service): RedirectResponse
    {
        $this->authorize('release', $item->recall);
        $service->release($item->batch, $request->user(), $request->string('reason')->toString() ?: 'Liberação de recall '.$item->recall_id);
        $item->update(['status' => 'released', 'updated_by' => $request->user()->id]);

        return back()->with('success', 'Lote liberado.');
    }
}
