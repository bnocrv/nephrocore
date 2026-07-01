<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Enums\InventoryAlertStatus;
use App\Modules\Inventory\Enums\InventoryExpirationAlertLevel;
use App\Modules\Inventory\Enums\InventorySafetyBlockType;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use Illuminate\Http\Request;

class InventoryRecallControlService
{
    public function __construct(private readonly InventoryRecallImpactService $impact, private readonly InventorySafetyBlockService $blocks, private readonly InventorySafetyAlertService $alerts) {}

    public function syncRecall(InventoryBatchRecall $recall, ?User $actor = null, ?Request $request = null): array
    {
        $stats = ['alerts' => 0, 'blocked' => 0];
        foreach ($recall->recallItems()->with('batch.item')->get() as $item) {
            if (! $item->batch) {
                continue;
            }
            $impact = $this->impact->batchImpact($item->batch);
            $alert = InventoryRecallAlert::query()->updateOrCreate(['recall_id' => $recall->id, 'batch_id' => $item->batch_id], ['unit_id' => $item->unit_id, 'item_id' => $item->item_id, 'alert_level' => ($impact['patients_count'] > 0 ? InventoryExpirationAlertLevel::Critical : InventoryExpirationAlertLevel::Warning)->value, 'status' => InventoryAlertStatus::Open->value, 'affected_quantity' => $impact['affected_quantity'], 'consumed_quantity' => $impact['consumed_quantity'], 'patients_impacted_count' => $impact['patients_count'], 'sessions_impacted_count' => $impact['sessions_count'], 'detected_at' => now(), 'metadata' => ['recall_number' => $recall->recall_number]]);
            $this->blocks->block($item->batch, InventorySafetyBlockType::Recall, 'Bloqueio automático por recall '.$recall->recall_number, $actor, $request, ['recall_id' => $recall->id, 'recall_alert_id' => $alert->id]);
            $this->alerts->recall($alert);
            $stats['alerts']++;
            $stats['blocked']++;
        }

        return $stats;
    }
}
