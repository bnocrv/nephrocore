<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryTransferRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InventorySearchService
{
    public function items(array $filters = []): LengthAwarePaginator
    {
        return InventoryItem::query()->with('category')->forCurrentUnit()->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))->orderBy('name')->paginate(20)->withQueryString();
    }

    public function batches(array $filters = []): LengthAwarePaginator
    {
        return InventoryBatch::query()->with(['item', 'supplier', 'location'])->forCurrentUnit()->when($filters['item_id'] ?? null, fn ($q, $id) => $q->where('item_id', $id))->orderByRaw('expiration_date is null, expiration_date asc')->paginate(20)->withQueryString();
    }

    public function movements(array $filters = []): LengthAwarePaginator
    {
        return InventoryMovement::query()->with(['item', 'batch', 'location', 'patient', 'hemodialysisSession'])->forCurrentUnit()->latest('occurred_at')->paginate(25)->withQueryString();
    }

    public function transfers(array $filters = []): LengthAwarePaginator
    {
        return InventoryTransferRequest::query()->with(['item', 'batch', 'fromLocation', 'toLocation'])->forCurrentUnit()->latest()->paginate(20)->withQueryString();
    }
}
