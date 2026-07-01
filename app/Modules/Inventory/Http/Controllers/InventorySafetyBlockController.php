<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Enums\InventorySafetyBlockType;
use App\Modules\Inventory\Http\Requests\BlockInventoryBatchRequest;
use App\Modules\Inventory\Http\Requests\ReleaseInventoryBatchRequest;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use App\Modules\Inventory\Services\InventorySafetyBlockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventorySafetyBlockController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('inventory_safety.view'), 403);

        return view('pages.inventory.safety.blocks', ['blocks' => InventorySafetyBlock::query()->with(['item', 'batch'])->where('unit_id', session('current_unit_id'))->latest('blocked_at')->paginate(20)]);
    }

    public function block(BlockInventoryBatchRequest $request, InventoryBatch $batch, InventorySafetyBlockService $service): RedirectResponse
    {
        $service->block($batch, InventorySafetyBlockType::from($request->validated('block_type')), $request->validated('reason'), $request->user(), $request);

        return back()->with('success', 'Lote bloqueado.');
    }

    public function release(ReleaseInventoryBatchRequest $request, InventoryBatch $batch, InventorySafetyBlockService $service): RedirectResponse
    {
        $service->release($batch, $request->user(), $request->validated('reason'), $request);

        return back()->with('success', 'Lote liberado com justificativa.');
    }
}
