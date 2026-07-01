<?php

namespace App\Modules\Financial\Services;

use App\Modules\Consumptions\Models\PatientConsumptionItem;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Support\Facades\DB;

class FinancialCostAnalysisService
{
    public function analyze(?int $unitId, int $month, int $year): array
    {
        $items = PatientConsumptionItem::query()->join('patient_consumptions as pc', 'pc.id', '=', 'patient_consumption_items.patient_consumption_id')->whereNull('pc.deleted_at')->whereNull('patient_consumption_items.deleted_at')->where('pc.status', 'confirmed')->whereMonth('pc.occurred_at', $month)->whereYear('pc.occurred_at', $year)->when($unitId, fn ($q) => $q->where('pc.unit_id', $unitId));
        $total = (float) (clone $items)->sum(DB::raw('coalesce(patient_consumption_items.total_cost, patient_consumption_items.quantity * patient_consumption_items.unit_cost, 0)'));
        $sessions = HemodialysisSession::query()->completed()->whereMonth('session_date', $month)->whereYear('session_date', $year)->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $sessionCount = (clone $sessions)->count();
        $patientCount = (clone $sessions)->distinct()->count('patient_id');

        return ['total_consumption_cost' => $total, 'completed_sessions' => $sessionCount, 'patients' => $patientCount, 'average_cost_per_session' => $this->divide($total, $sessionCount), 'average_cost_per_patient' => $this->divide($total, $patientCount), 'by_patient' => (clone $items)->selectRaw('pc.patient_id, sum(coalesce(patient_consumption_items.total_cost, patient_consumption_items.quantity * patient_consumption_items.unit_cost, 0)) as total')->groupBy('pc.patient_id')->orderByDesc('total')->limit(30)->get()->toArray()];
    }

    private function divide(float $value, int $count): float
    {
        return $count ? round($value / $count, 2) : 0;
    }
}
