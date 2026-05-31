<?php

namespace App\Modules\Consumptions\Services;

use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionItem;
use Illuminate\Support\Facades\DB;

class PatientConsumptionDashboardService
{
    public function metrics(?int $unitId = null): array
    {
        $consumptions = PatientConsumption::query()->when($unitId, fn ($query) => $query->where('unit_id', $unitId));
        $items = PatientConsumptionItem::query()->when($unitId, fn ($query) => $query->where('unit_id', $unitId));

        return [
            'today_consumptions' => (clone $consumptions)->whereDate('occurred_at', today())->count(),
            'hd_consumptions' => (clone $consumptions)->whereNotNull('hemodialysis_session_id')->whereDate('occurred_at', today())->count(),
            'returns' => (clone $items)->where('returned_quantity', '>', 0)->count(),
            'wastes' => (clone $items)->where('wasted_quantity', '>', 0)->count(),
            'operational_cost' => (float) (clone $items)->sum('total_cost'),
            'top_materials' => $this->topItems($unitId, false),
            'top_medications' => $this->topItems($unitId, true),
            'by_unit' => PatientConsumption::query()->select('unit_id', DB::raw('count(*) as total'))->groupBy('unit_id')->get(),
            'by_patient' => PatientConsumption::query()->select('patient_id', DB::raw('count(*) as total'))->when($unitId, fn ($query) => $query->where('unit_id', $unitId))->groupBy('patient_id')->orderByDesc('total')->limit(8)->get(),
        ];
    }

    private function topItems(?int $unitId, bool $medications)
    {
        return PatientConsumptionItem::query()
            ->join('inventory_items', 'inventory_items.id', '=', 'patient_consumption_items.inventory_item_id')
            ->select('inventory_items.name', DB::raw('sum(patient_consumption_items.quantity) as total_quantity'))
            ->when($unitId, fn ($query) => $query->where('patient_consumption_items.unit_id', $unitId))
            ->where('inventory_items.medication', $medications)
            ->groupBy('inventory_items.name')
            ->orderByDesc('total_quantity')
            ->limit(8)
            ->get();
    }
}
