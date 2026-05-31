<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryStockService;
use Illuminate\Support\Collection;

class PurchaseSuggestionService
{
    public function __construct(private readonly InventoryStockService $stock) {}

    public function suggestions(?int $unitId = null): Collection
    {
        $unitId ??= session('current_unit_id');

        return InventoryItem::query()
            ->when($unitId, fn ($query) => $query->where('unit_id', $unitId))
            ->active()
            ->orderBy('name')
            ->get()
            ->map(function (InventoryItem $item) use ($unitId): ?array {
                $balance = $this->stock->balance($item, $unitId);
                $threshold = (float) ($item->reorder_point ?: $item->minimum_stock);
                if ($threshold <= 0 || $balance > $threshold) {
                    return null;
                }

                $suggested = max((float) $item->minimum_stock - $balance, (float) $item->reorder_point - $balance, 1);

                return [
                    'item' => $item,
                    'balance' => $balance,
                    'threshold' => $threshold,
                    'suggested_quantity' => $suggested,
                    'priority' => $item->dialysis_supply ? 'critical' : 'warning',
                    'reasons' => array_values(array_filter([
                        $balance <= (float) $item->minimum_stock ? 'Abaixo do estoque mínimo' : null,
                        $item->dialysis_supply ? 'Item crítico para hemodiálise' : null,
                        $item->requires_expiration ? 'Controlar validade no recebimento' : null,
                    ])),
                ];
            })
            ->filter()
            ->values();
    }
}
