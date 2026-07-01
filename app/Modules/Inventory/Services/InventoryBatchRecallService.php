<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Inventory\Enums\InventoryBatchRecallItemStatus;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallStatus;
use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchRecallItem;
use Illuminate\Http\Request;

class InventoryBatchRecallService
{
    public function __construct(private readonly InventoryBatchRecallImpactService $impact, private readonly InventoryBatchTraceService $trace, private readonly NotificationService $notifications, private readonly AuditLogger $audit, private readonly InventoryRecallControlService $recallControl) {}

    public function create(array $data, User $actor, ?Request $request = null): InventoryBatchRecall
    {
        $recall = InventoryBatchRecall::query()->create($data + ['status' => $data['status'] ?? InventoryBatchRecallStatus::Open->value, 'issued_at' => $data['issued_at'] ?? now(), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->warning('inventory.recall_created', $recall, ['recall_id' => $recall->id, 'unit_id' => $recall->unit_id, 'severity' => $recall->severity?->value], $request);

        if ($recall->severity === InventoryBatchRecallSeverity::Critical) {
            $this->notifications->notifyPermission('inventory_recalls.view', ['title' => 'Recall crítico aberto', 'message' => $recall->title, 'category' => 'inventory', 'severity' => 'critical', 'unit_id' => $recall->unit_id, 'metadata' => ['recall_id' => $recall->id]]);
        }

        return $recall;
    }

    public function addBatch(InventoryBatchRecall $recall, InventoryBatch $batch, User $actor, ?Request $request = null): InventoryBatchRecallItem
    {
        $impact = $this->impact->impact($batch);
        $item = InventoryBatchRecallItem::query()->updateOrCreate(['recall_id' => $recall->id, 'batch_id' => $batch->id], ['item_id' => $batch->item_id, 'unit_id' => $batch->unit_id, 'affected_quantity' => $impact['affected_quantity'], 'located_quantity' => $impact['located_quantity'], 'consumed_quantity' => $impact['consumed_quantity'], 'status' => $impact['consumed_quantity'] > 0 ? InventoryBatchRecallItemStatus::PartiallyConsumed->value : InventoryBatchRecallItemStatus::Located->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->trace->register($batch, InventoryBatchTraceEventType::Recalled, ['quantity' => $impact['affected_quantity'], 'description' => $recall->title, 'reference_type' => $recall->getMorphClass(), 'reference_id' => $recall->id], $actor);
        $this->audit->warning('inventory.recall_item_added', $recall, ['recall_id' => $recall->id, 'batch_id' => $batch->id, 'item_id' => $batch->item_id, 'unit_id' => $batch->unit_id], $request);

        if ($impact['patients'] > 0) {
            $this->notifications->notifyPermission('inventory_traceability.patient_exposure', ['title' => 'Paciente exposto identificado', 'message' => $impact['patients'].' paciente(s) com uso do lote '.$batch->batch_number.'.', 'category' => 'inventory', 'severity' => 'warning', 'unit_id' => $batch->unit_id, 'metadata' => ['batch_id' => $batch->id, 'recall_id' => $recall->id]]);
        }
        if ($impact['located_quantity'] > 0) {
            $this->notifications->notifyPermission('inventory_recalls.quarantine', ['title' => 'Lote afetado ainda disponível', 'message' => $batch->item?->name.' lote '.$batch->batch_number.' tem '.$impact['located_quantity'].' unidade(s) em estoque.', 'category' => 'inventory', 'severity' => 'warning', 'unit_id' => $batch->unit_id, 'metadata' => ['batch_id' => $batch->id, 'recall_id' => $recall->id, 'quantity' => $impact['located_quantity']]]);
        }
        $this->recallControl->syncRecall($recall, $actor, $request);

        return $item;
    }

    public function update(InventoryBatchRecall $recall, array $data, User $actor, ?Request $request = null): InventoryBatchRecall
    {
        $recall->update($data + ['updated_by' => $actor->id]);
        $this->audit->info('inventory.recall_updated', $recall, ['recall_id' => $recall->id, 'unit_id' => $recall->unit_id], $request);

        return $recall->refresh();
    }

    public function close(InventoryBatchRecall $recall, User $actor, ?string $notes = null, ?Request $request = null): InventoryBatchRecall
    {
        $recall->update(['status' => InventoryBatchRecallStatus::Completed->value, 'closed_by' => $actor->id, 'closed_at' => now(), 'closure_notes' => $notes, 'updated_by' => $actor->id]);
        foreach ($recall->recallItems()->with('batch')->get() as $item) {
            if ($item->batch) {
                $this->trace->register($item->batch, InventoryBatchTraceEventType::RecallClosed, ['reference_type' => $recall->getMorphClass(), 'reference_id' => $recall->id, 'description' => $notes ?: 'Recall encerrado'], $actor);
            }
        }
        $this->audit->info('inventory.recall_closed', $recall, ['recall_id' => $recall->id, 'unit_id' => $recall->unit_id], $request);
        $this->notifications->notifyPermission('inventory_recalls.view', ['title' => 'Recall encerrado', 'message' => $recall->title, 'category' => 'inventory', 'severity' => 'info', 'unit_id' => $recall->unit_id, 'metadata' => ['recall_id' => $recall->id]]);

        return $recall->refresh();
    }

    public function batchHasOpenRecall(InventoryBatch $batch): bool
    {
        return InventoryBatchRecallItem::query()->where('batch_id', $batch->id)->whereHas('recall', fn ($q) => $q->open())->exists();
    }
}
