<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Enums\InventoryDisposalReason;
use App\Modules\Inventory\Http\Requests\DisposeInventoryBatchRequest;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Services\InventoryDisposalService;
use Illuminate\Http\RedirectResponse;

class InventoryDisposalController extends Controller
{
    public function dispose(DisposeInventoryBatchRequest $request, InventoryBatch $batch, InventoryDisposalService $service): RedirectResponse
    {
        $service->dispose($batch, (float) $request->validated('quantity'), InventoryDisposalReason::from($request->validated('disposal_reason')), $request->user(), $request, $request->validated());

        return back()->with('success', 'Descarte registrado com movimento e rastreabilidade.');
    }
}
