<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Enums\RiskSeverity;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Models\PatientClinicalCondition;
use App\Modules\Clinical\Models\PatientRiskFactor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ClinicalAlertService
{
    public function forPatient(Patient $patient): Collection
    {
        return collect()
            ->merge($this->conditionAlerts($patient))
            ->merge($this->allergyAlerts($patient))
            ->merge($this->riskAlerts($patient))
            ->sortByDesc(fn (array $alert): int => $alert['priority'])
            ->values();
    }

    public function criticalPatientCount(): int
    {
        if (! $this->ready()) {
            return 0;
        }

        $conditionPatients = PatientClinicalCondition::query()->forCurrentUnit()->active()->critical()->pluck('patient_id');
        $allergyPatients = PatientAllergy::query()->forCurrentUnit()->active()->critical()->pluck('patient_id');
        $riskPatients = PatientRiskFactor::query()->forCurrentUnit()->active()->critical()->pluck('patient_id');

        return $conditionPatients->merge($allergyPatients)->merge($riskPatients)->unique()->count();
    }

    public function isolationPatientCount(): int
    {
        return $this->ready() ? PatientClinicalCondition::query()->forCurrentUnit()->active()->requiringIsolation()->distinct('patient_id')->count('patient_id') : 0;
    }

    public function anticoagulatedPatientCount(): int
    {
        return $this->ready() ? PatientClinicalCondition::query()->forCurrentUnit()->active()->where('condition_type', ClinicalConditionType::Anticoagulation->value)->distinct('patient_id')->count('patient_id') : 0;
    }

    public function severeAllergyCount(): int
    {
        return $this->ready() ? PatientAllergy::query()->forCurrentUnit()->active()->severe()->count() : 0;
    }

    public function elevatedRiskCount(): int
    {
        return $this->ready() ? PatientRiskFactor::query()->forCurrentUnit()->active()->whereIn('severity', [RiskSeverity::High->value, RiskSeverity::Critical->value])->count() : 0;
    }

    public function chronicPrevalence(int $limit = 5): Collection
    {
        if (! $this->ready()) {
            return collect();
        }

        return PatientClinicalCondition::query()
            ->forCurrentUnit()
            ->active()
            ->chronic()
            ->selectRaw('condition_type, count(*) as total')
            ->groupBy('condition_type')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn (PatientClinicalCondition $row): array => [
                'type' => $row->condition_type,
                'label' => ClinicalConditionType::tryFrom((string) $row->condition_type)?->label() ?? 'Outra',
                'total' => (int) $row->total,
            ]);
    }

    public function ready(): bool
    {
        try {
            return Schema::hasTable('patient_clinical_conditions')
                && Schema::hasTable('patient_allergies')
                && Schema::hasTable('patient_risk_factors');
        } catch (\Throwable) {
            return false;
        }
    }

    private function conditionAlerts(Patient $patient): Collection
    {
        if (! $this->ready()) {
            return collect();
        }

        return $patient->activeClinicalConditions()
            ->where(fn ($query) => $query->where('requires_alert', true)->orWhere('requires_isolation', true)->orWhereIn('severity', [ClinicalConditionSeverity::Severe->value, ClinicalConditionSeverity::Critical->value]))
            ->get()
            ->map(fn (PatientClinicalCondition $condition): array => [
                'kind' => 'condition',
                'title' => $condition->display_name,
                'description' => $condition->alert_summary,
                'severity' => $condition->severity === ClinicalConditionSeverity::Critical->value || $condition->requires_isolation ? 'critical' : 'warning',
                'badge' => $condition->risk_badge,
                'priority' => $condition->requires_isolation ? 100 : ($condition->severity === ClinicalConditionSeverity::Critical->value ? 90 : 60),
                'href' => route('clinical.patients.conditions.show', [$patient, $condition]),
            ]);
    }

    private function allergyAlerts(Patient $patient): Collection
    {
        if (! $this->ready()) {
            return collect();
        }

        return $patient->activeAllergies()->requiringAlert()->get()->map(fn (PatientAllergy $allergy): array => [
            'kind' => 'allergy',
            'title' => $allergy->display_name,
            'description' => $allergy->alert_summary,
            'severity' => $allergy->severity === AllergySeverity::Anaphylactic->value ? 'critical' : 'warning',
            'badge' => $allergy->risk_badge,
            'priority' => $allergy->severity === AllergySeverity::Anaphylactic->value ? 95 : 70,
            'href' => route('clinical.patients.allergies.show', [$patient, $allergy]),
        ]);
    }

    private function riskAlerts(Patient $patient): Collection
    {
        if (! $this->ready()) {
            return collect();
        }

        return $patient->activeRiskFactors()->requiringAlert()->get()->map(fn (PatientRiskFactor $risk): array => [
            'kind' => 'risk',
            'title' => $risk->display_name,
            'description' => $risk->typeLabel(),
            'severity' => $risk->severity === RiskSeverity::Critical->value ? 'critical' : 'warning',
            'badge' => $risk->risk_badge,
            'priority' => $risk->risk_factor_type === RiskFactorType::Immunosuppression->value ? 85 : ($risk->severity === RiskSeverity::Critical->value ? 80 : 55),
            'href' => route('clinical.patients.risk-factors.show', [$patient, $risk]),
        ]);
    }
}
