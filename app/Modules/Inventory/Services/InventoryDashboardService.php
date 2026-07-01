<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Enums\InventoryTransferStatus;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\InventoryDisposalRecord;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use App\Modules\Inventory\Models\InventoryTransferRequest;

class InventoryDashboardService
{
    public function __construct(private readonly InventoryAlertService $alerts) {}

    public function dashboard(?int $unitId = null): array
    {
        $unitId ??= session('current_unit_id');
        $alerts = $this->alerts->alerts($unitId);

        return [
            'cards' => [
                ['label' => 'Itens cadastrados', 'value' => InventoryItem::query()->when($unitId, fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))->count(), 'tone' => 'blue'],
                ['label' => 'Estoque baixo', 'value' => count($alerts['low_stock']), 'tone' => 'amber'],
                ['label' => 'Lotes vencidos', 'value' => count($alerts['expired_batches']), 'tone' => 'red'],
                ['label' => 'A vencer', 'value' => count($alerts['expiring_batches']), 'tone' => 'orange'],
                ['label' => 'Consumo do mês', 'value' => InventoryMovement::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('movement_type', InventoryMovementType::Consumption->value)->where('occurred_at', '>=', now()->startOfMonth())->count(), 'tone' => 'emerald'],
                ['label' => 'Transferências pendentes', 'value' => InventoryTransferRequest::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('status', InventoryTransferStatus::Requested->value)->count(), 'tone' => 'amber'],
                ['label' => 'Divergências inventário', 'value' => InventoryCount::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('difference', '!=', 0)->whereNull('adjustment_movement_id')->count(), 'tone' => 'red'],
                ['label' => 'Controlados', 'value' => InventoryItem::query()->when($unitId, fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))->where('controlled', true)->count(), 'tone' => 'slate'],
                ['label' => 'Insumos HD críticos', 'value' => InventoryItem::query()->when($unitId, fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))->where('dialysis_supply', true)->where('minimum_stock', '>', 0)->count(), 'tone' => 'blue'],
                ['label' => 'Recalls abertos', 'value' => InventoryBatchRecall::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->open()->count(), 'tone' => 'red'],
                ['label' => 'Lotes em quarentena', 'value' => InventoryBatch::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('status', InventoryBatchStatus::Quarantined->value)->count(), 'tone' => 'amber'],
                ['label' => 'Lotes bloqueados', 'value' => InventoryBatch::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('status', InventoryBatchStatus::Blocked->value)->count(), 'tone' => 'red'],
                ['label' => 'Descarte do mês', 'value' => InventoryDisposalRecord::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('disposed_at', '>=', now()->startOfMonth())->sum('quantity'), 'tone' => 'slate'],
                ['label' => 'Pacientes expostos', 'value' => InventoryBatchTraceEvent::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereNotNull('patient_id')->distinct('patient_id')->count('patient_id'), 'tone' => 'orange'],
                ['label' => 'Pacientes em recall', 'value' => InventoryRecallAlert::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('status', 'open')->sum('patients_impacted_count'), 'tone' => 'orange'],
                ['label' => 'Rastro incompleto', 'value' => InventoryBatch::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereDoesntHave('traceEvents')->count(), 'tone' => 'slate'],
                ['label' => 'Vencidos consumidos', 'value' => InventoryMovement::query()->where('movement_type', InventoryMovementType::Consumption->value)->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereHas('batch', fn ($q) => $q->whereDate('expiration_date', '<', now()))->count(), 'tone' => 'red'],
            ],
            'alerts' => collect($alerts)->flatten(1)->values()->all(),
            'recent_movements' => InventoryMovement::query()->with(['item', 'batch'])->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->latest('occurred_at')->limit(10)->get(),
            'expiring_batches' => InventoryBatch::query()->with('item')->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->whereBetween('expiration_date', [today(), today()->addDays(45)])->orderBy('expiration_date')->limit(10)->get(),
        ];
    }
}
