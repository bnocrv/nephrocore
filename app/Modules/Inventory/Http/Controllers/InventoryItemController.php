<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Http\Requests\StoreInventoryItemRequest;
use App\Modules\Inventory\Models\InventoryCategory;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryItemService;
use App\Modules\Inventory\Services\InventorySearchService;
use App\Modules\Inventory\Services\InventoryStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function index(Request $request, InventorySearchService $search): View
    {
        $this->authorize('viewAny', InventoryItem::class);

        return view('pages.inventory.items.index', ['items' => $search->items($request->all())]);
    }

    public function create(): View
    {
        $this->authorize('create', InventoryItem::class);

        return view('pages.inventory.items.create', $this->form(new InventoryItem(['unit_id' => session('current_unit_id'), 'active' => true])));
    }

    public function store(StoreInventoryItemRequest $request, InventoryItemService $service): RedirectResponse
    {
        $item = $service->create($this->dataForCurrentUnit($request), $request->user(), $request);

        return redirect()->route('inventory.items.show', $item)->with('success', 'Item cadastrado.');
    }

    public function show(InventoryItem $item, InventoryStockService $stock): View
    {
        $this->authorize('view', $item);

        return view('pages.inventory.items.show', ['item' => $item->load(['category', 'batches.location', 'movements' => fn ($q) => $q->latest()->limit(20)]), 'balance' => $stock->balance($item, session('current_unit_id'))]);
    }

    public function edit(InventoryItem $item): View
    {
        $this->authorize('update', $item);

        return view('pages.inventory.items.edit', $this->form($item));
    }

    public function update(StoreInventoryItemRequest $request, InventoryItem $item, InventoryItemService $service): RedirectResponse
    {
        $this->authorize('update', $item);
        $service->update($item, $this->dataForCurrentUnit($request, $item->unit_id), $request->user(), $request);

        return redirect()->route('inventory.items.show', $item)->with('success', 'Item atualizado.');
    }

    private function form(InventoryItem $item): array
    {
        return ['item' => $item, 'types' => InventoryItemType::cases(), 'units' => InventoryUnitOfMeasure::cases(), 'categories' => InventoryCategory::query()->forCurrentUnit()->active()->orderBy('name')->get()];
    }

    private function booleans(Request $request): array
    {
        return ['controlled' => $request->boolean('controlled'), 'medication' => $request->boolean('medication'), 'dialysis_supply' => $request->boolean('dialysis_supply'), 'requires_batch' => $request->boolean('requires_batch', true), 'requires_expiration' => $request->boolean('requires_expiration', true), 'active' => $request->boolean('active', true)];
    }

    private function dataForCurrentUnit(StoreInventoryItemRequest $request, ?int $currentUnitId = null): array
    {
        $data = $request->validated() + $this->booleans($request);
        $data['unit_id'] = $currentUnitId ?? session('current_unit_id');

        return $data;
    }
}
