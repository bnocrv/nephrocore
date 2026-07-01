<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Enums\InventoryAlertStatus;
use App\Modules\Inventory\Enums\InventoryExpirationAlertLevel;
use App\Modules\Inventory\Enums\InventorySafetyBlockType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryExpirationAlert;

class InventoryExpirationControlService
{
    public function __construct(private readonly InventorySafetyBlockService $blocks, private readonly InventorySafetyAlertService $alerts) {}

    public function scan(?int $unitId = null, ?User $actor = null, int $windowDays = 60): array
    {
        $stats = ['scanned' => 0, 'alerts' => 0, 'blocked' => 0];
        InventoryBatch::query()->with('item')->where('quantity_available', '>', 0)->whereNotNull('expiration_date')->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereDate('expiration_date', '<=', today()->addDays($windowDays))->chunkById(100, function ($batches) use (&$stats, $actor): void {
            foreach ($batches as $batch) {
                $stats['scanned']++;
                $alert = $this->alertFor($batch);
                $stats['alerts']++;
                if ($alert->alert_level === InventoryExpirationAlertLevel::Expired) {
                    $this->blocks->block($batch, InventorySafetyBlockType::Expired, 'Bloqueio automático por validade vencida', $actor, metadata: ['expiration_alert_id' => $alert->id]);
                    $stats['blocked']++;
                }
                $this->alerts->expiration($alert);
            }
        });

        return $stats;
    }

    public function alertFor(InventoryBatch $batch): InventoryExpirationAlert
    {
        $days = today()->diffInDays($batch->expiration_date, false);
        $level = match (true) {
            $days < 0 => InventoryExpirationAlertLevel::Expired, $days <= 7 => InventoryExpirationAlertLevel::Critical, $days <= 30 => InventoryExpirationAlertLevel::Warning, default => InventoryExpirationAlertLevel::Info
        };

        return InventoryExpirationAlert::query()->updateOrCreate(['unit_id' => $batch->unit_id, 'batch_id' => $batch->id, 'alert_level' => $level->value], ['item_id' => $batch->item_id, 'status' => InventoryAlertStatus::Open->value, 'expiration_date' => $batch->expiration_date, 'days_until_expiration' => $days, 'quantity_available' => $batch->quantity_available, 'first_detected_at' => now(), 'metadata' => ['batch_number' => $batch->batch_number, 'item_name' => $batch->item?->name]]);
    }
}
