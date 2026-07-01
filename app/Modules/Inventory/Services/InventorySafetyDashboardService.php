<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\InventoryAlertStatus;
use App\Modules\Inventory\Enums\InventoryDisposalReason;
use App\Modules\Inventory\Enums\InventorySafetyBlockStatus;
use App\Modules\Inventory\Models\InventoryDisposalRecord;
use App\Modules\Inventory\Models\InventoryExpirationAlert;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use App\Modules\Inventory\Models\InventorySafetyBlock;

class InventorySafetyDashboardService
{
    public function dashboard(?int $unitId = null): array
    {
        $unitId ??= session('current_unit_id');
        $unit = fn ($q) => $unitId ? $q->where('unit_id', $unitId) : $q;

        return [
            'cards' => [
                ['label' => 'Lotes vencidos', 'value' => InventoryExpirationAlert::query()->where('alert_level', 'expired')->where('status', InventoryAlertStatus::Open->value)->tap($unit)->count(), 'tone' => 'red'],
                ['label' => 'Vencendo em 30 dias', 'value' => InventoryExpirationAlert::query()->whereIn('alert_level', ['warning', 'critical'])->where('status', InventoryAlertStatus::Open->value)->tap($unit)->count(), 'tone' => 'amber'],
                ['label' => 'Alertas de recall', 'value' => InventoryRecallAlert::query()->where('status', InventoryAlertStatus::Open->value)->tap($unit)->count(), 'tone' => 'red'],
                ['label' => 'Bloqueios ativos', 'value' => InventorySafetyBlock::query()->where('status', InventorySafetyBlockStatus::Active->value)->tap($unit)->count(), 'tone' => 'red'],
                ['label' => 'Descarte do mês', 'value' => InventoryDisposalRecord::query()->where('disposed_at', '>=', now()->startOfMonth())->tap($unit)->sum('quantity'), 'tone' => 'slate'],
                ['label' => 'Pacientes impactados', 'value' => InventoryRecallAlert::query()->where('status', InventoryAlertStatus::Open->value)->tap($unit)->sum('patients_impacted_count'), 'tone' => 'orange'],
                ['label' => 'Controlados bloqueados', 'value' => InventorySafetyBlock::query()->where('status', InventorySafetyBlockStatus::Active->value)->whereHas('item', fn ($q) => $q->where('controlled', true))->tap($unit)->count(), 'tone' => 'red'],
            ],
            'expiration_alerts' => InventoryExpirationAlert::query()->with(['item', 'batch'])->where('status', InventoryAlertStatus::Open->value)->tap($unit)->latest()->limit(12)->get(),
            'recall_alerts' => InventoryRecallAlert::query()->with(['item', 'batch', 'recall'])->where('status', InventoryAlertStatus::Open->value)->tap($unit)->latest()->limit(12)->get(),
            'blocks' => InventorySafetyBlock::query()->with(['item', 'batch'])->where('status', InventorySafetyBlockStatus::Active->value)->tap($unit)->latest('blocked_at')->limit(12)->get(),
            'disposals' => InventoryDisposalRecord::query()->with(['item', 'batch'])->tap($unit)->latest('disposed_at')->limit(8)->get(),
            'disposal_reasons' => collect(InventoryDisposalReason::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
        ];
    }
}
