<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Purchases\Models\PurchaseOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PurchaseSearchService
{
    public function orders(array $filters = []): LengthAwarePaginator
    {
        return PurchaseOrder::query()
            ->with(['supplier', 'items'])
            ->forCurrentUnit()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['supplier_id'] ?? null, fn ($query, $supplierId) => $query->where('supplier_id', $supplierId))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($q) => $q->where('order_number', 'like', "%{$term}%")->orWhereHas('supplier', fn ($s) => $s->where('legal_name', 'like', "%{$term}%")->orWhere('trade_name', 'like', "%{$term}%"))))
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }
}
