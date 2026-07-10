<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Http\Requests\StoreInventoryBatchRequest;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Inventory\Services\InventoryBatchService;
use App\Modules\Inventory\Services\InventorySearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryBatchController extends Controller
{
    public function index(Request $request, InventorySearchService $search): View
    {
        $this->authorize('viewAny', InventoryBatch::class);

        return view('pages.inventory.batches.index', ['batches' => $search->batches($request->all())]);
    }

    public function create(): View
    {
        $this->authorize('create', InventoryBatch::class);

        return view('pages.inventory.batches.create', $this->form());
    }

    public function store(StoreInventoryBatchRequest $request, InventoryBatchService $service): RedirectResponse
    {
        $item = InventoryItem::query()->forCurrentUnit()->findOrFail($request->validated('item_id'));
        $data = $request->validated();
        $data['unit_id'] = $item->unit_id;
        $data['quantity_available'] = $request->input('quantity_available', 0);
        $batch = $service->create($data, $request->user(), $request);

        return redirect()->route('inventory.batches.show', $batch)->with('success', 'Lote cadastrado.');
    }

    public function show(InventoryBatch $batch): View
    {
        $this->authorize('view', $batch);

        return view('pages.inventory.batches.show', ['batch' => $batch->load(['item', 'supplier', 'location', 'movements' => fn ($q) => $q->latest()->limit(20)])]);
    }

    private function form(): array
    {
        return ['items' => InventoryItem::query()->forCurrentUnit()->active()->orderBy('name')->get(), 'suppliers' => InventorySupplier::query()->active()->orderBy('legal_name')->get(), 'locations' => InventoryLocation::query()->forCurrentUnit()->active()->orderBy('name')->get()];
    }
}
