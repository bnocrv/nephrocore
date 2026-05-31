<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Core\Services\NotificationService;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;

class InventoryAlertService
{
    public function __construct(private readonly NotificationService $notifications, private readonly InventoryStockService $stock) {}

    public function alerts(?int $unitId = null): array
    {
        return [
            'low_stock' => $this->lowStock($unitId),
            'expired_batches' => $this->expiredBatches($unitId),
            'expiring_batches' => $this->expiringBatches($unitId),
        ];
    }

    public function lowStock(?int $unitId = null): array
    {
        return InventoryItem::query()->active()->when($unitId, fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))->get()
            ->filter(fn (InventoryItem $item): bool => $item->minimum_stock !== null && $this->stock->balance($item, $unitId) <= (float) $item->minimum_stock)
            ->map(fn (InventoryItem $item): array => ['type' => 'low_stock', 'severity' => 'warning', 'item_id' => $item->id, 'title' => 'Estoque baixo', 'message' => $item->name.' está abaixo do mínimo.', 'balance' => $this->stock->balance($item, $unitId), 'minimum' => (float) $item->minimum_stock])
            ->values()->all();
    }

    public function expiredBatches(?int $unitId = null): array
    {
        return InventoryBatch::query()->with('item')->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereNotNull('expiration_date')->where('expiration_date', '<', today())->where('quantity_available', '>', 0)->get()
            ->map(fn (InventoryBatch $batch): array => ['type' => 'expired_batch', 'severity' => 'critical', 'batch_id' => $batch->id, 'item_id' => $batch->item_id, 'title' => 'Lote vencido', 'message' => $batch->item?->name.' lote '.$batch->batch_number.' vencido.'])
            ->values()->all();
    }

    public function expiringBatches(?int $unitId = null, int $days = 45): array
    {
        return InventoryBatch::query()->with('item')->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereBetween('expiration_date', [today(), today()->addDays($days)])->where('quantity_available', '>', 0)->orderBy('expiration_date')->get()
            ->map(fn (InventoryBatch $batch): array => ['type' => 'expiring_batch', 'severity' => 'warning', 'batch_id' => $batch->id, 'item_id' => $batch->item_id, 'title' => 'Lote próximo do vencimento', 'message' => $batch->item?->name.' vence em '.$batch->expiration_date?->format('d/m/Y').'.'])
            ->values()->all();
    }

    public function notifyIfNeeded(InventoryItem $item, ?int $unitId): void
    {
        $balance = $this->stock->balance($item, $unitId);
        if ($item->minimum_stock !== null && $balance <= (float) $item->minimum_stock) {
            $this->notifications->notifyPermission('inventory_alerts.view', ['title' => 'Estoque baixo', 'message' => $item->name.' abaixo do mínimo operacional.', 'category' => 'inventory', 'severity' => $item->dialysis_supply ? 'critical' : 'warning', 'unit_id' => $unitId, 'metadata' => ['item_id' => $item->id, 'balance' => $balance]]);
        }
    }
}
