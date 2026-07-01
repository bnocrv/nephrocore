<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Core\Services\NotificationService;
use App\Modules\Inventory\Models\InventoryExpirationAlert;
use App\Modules\Inventory\Models\InventoryRecallAlert;

class InventorySafetyAlertService
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function expiration(InventoryExpirationAlert $alert): void
    {
        if (! in_array($alert->alert_level?->value, ['critical', 'expired'], true)) {
            return;
        }
        $this->notifications->notifyPermission('inventory_expiration_alerts.view', ['title' => 'Alerta de validade', 'message' => $alert->item?->name.' lote '.$alert->batch?->batch_number.' '.$alert->alert_level->label().'.', 'category' => 'inventory', 'severity' => $alert->alert_level->value === 'expired' ? 'critical' : 'warning', 'unit_id' => $alert->unit_id, 'metadata' => ['alert_id' => $alert->id, 'batch_id' => $alert->batch_id]]);
    }

    public function recall(InventoryRecallAlert $alert): void
    {
        $this->notifications->notifyPermission('inventory_recall_alerts.view', ['title' => 'Alerta de recall', 'message' => $alert->item?->name.' lote '.$alert->batch?->batch_number.' bloqueado por recall.', 'category' => 'inventory', 'severity' => 'critical', 'unit_id' => $alert->unit_id, 'metadata' => ['alert_id' => $alert->id, 'batch_id' => $alert->batch_id, 'recall_id' => $alert->recall_id]]);
    }
}
