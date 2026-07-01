<?php

namespace App\Modules\NursingSAE\Services;

use App\Modules\NursingSAE\Models\NursingCarePlan;
use App\Modules\NursingSAE\Models\NursingDiagnosis;
use App\Modules\NursingSAE\Models\NursingEvolution;
use App\Modules\NursingSAE\Models\NursingInterventionCheck;
use App\Modules\NursingSAE\Models\NursingPrescription;
use App\Modules\NursingSAE\Models\NursingRiskAssessment;
use App\Modules\NursingSAE\Models\NursingSAERecord;

class NursingSAEDashboardService
{
    public function metrics(): array
    {
        $unit = session('current_unit_id');
        $inUnit = fn ($q) => $q->when($unit, fn ($q, $unit) => $q->whereHas('record', fn ($r) => $r->where('unit_id', $unit)));
        $checkUnit = fn ($q) => $q->when($unit, fn ($q, $unit) => $q->whereHas('prescription.record', fn ($r) => $r->where('unit_id', $unit)));

        return ['open_records' => NursingSAERecord::query()->forCurrentUnit()->open()->count(), 'pending_records' => NursingSAERecord::query()->forCurrentUnit()->where('status', 'pending')->count(), 'pending_prescriptions' => NursingPrescription::query()->tap($inUnit)->where('status', 'active')->whereDoesntHave('checks')->count(), 'delayed_checks' => NursingPrescription::query()->tap($inUnit)->where('status', 'active')->where('starts_at', '<', now()->subMinutes(60))->whereDoesntHave('checks')->count(), 'high_risks' => NursingRiskAssessment::query()->tap($inUnit)->where('classification', 'high')->count(), 'critical_risks' => NursingRiskAssessment::query()->tap($inUnit)->where('classification', 'critical')->count(), 'shift_evolutions' => NursingEvolution::query()->tap($inUnit)->where('recorded_at', '>=', now()->subHours(8))->count(), 'overdue_plans' => NursingCarePlan::query()->tap($inUnit)->where('status', 'active')->whereDate('target_date', '<', today())->count(), 'active_nanda_diagnoses' => NursingDiagnosis::query()->tap($inUnit)->whereNotNull('nanda_diagnosis_id')->where('status', 'active')->count(), 'diagnoses_without_nanda' => NursingDiagnosis::query()->tap($inUnit)->whereNull('nanda_diagnosis_id')->where('status', 'active')->count(), 'active_nic_prescriptions' => NursingPrescription::query()->tap($inUnit)->where('status', 'active')->whereHas('nicLink')->count(), 'nic_pending_checks' => NursingInterventionCheck::query()->tap($checkUnit)->whereNotNull('nic_activity_id')->where('status', 'pending')->count(), 'nic_delayed_checks' => NursingInterventionCheck::query()->tap($checkUnit)->whereNotNull('nic_activity_id')->where('status', 'pending')->where('scheduled_at', '<', now()->subMinutes(60))->count(), 'prescriptions_without_nic' => NursingPrescription::query()->tap($inUnit)->where('status', 'active')->whereDoesntHave('nicLink')->count()];
    }
}
