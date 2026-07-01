<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Models\Patient;

class ClinicalProfileSummaryService
{
    public function __construct(private readonly ClinicalAlertService $alerts) {}

    public function forPatient(Patient $patient): array
    {
        if (! $this->alerts->ready()) {
            return [
                'conditions' => collect(),
                'allergies' => collect(),
                'risks' => collect(),
                'alerts' => collect(),
                'badges' => collect(),
                'metrics' => ['conditions' => 0, 'allergies' => 0, 'risks' => 0],
            ];
        }

        $conditions = $patient->activeClinicalConditions()->latest()->limit(8)->get();
        $allergies = $patient->activeAllergies()->latest()->limit(8)->get();
        $risks = $patient->activeRiskFactors()->latest()->limit(8)->get();
        $alerts = $this->alerts->forPatient($patient);

        $badges = collect();
        if ($conditions->contains('requires_isolation', true)) {
            $badges->push(['label' => 'Isolamento', 'tone' => 'red']);
        }
        if ($conditions->contains('condition_type', ClinicalConditionType::Anticoagulation->value)) {
            $badges->push(['label' => 'Anticoagulação', 'tone' => 'amber']);
        }
        if ($conditions->where('is_chronic', true)->isNotEmpty()) {
            $badges->push(['label' => 'Condição crônica', 'tone' => 'blue']);
        }
        if ($allergies->where('severity', 'anaphylactic')->isNotEmpty()) {
            $badges->push(['label' => 'Alergia crítica', 'tone' => 'red']);
        }
        if ($risks->contains('risk_factor_type', RiskFactorType::Immunosuppression->value)) {
            $badges->push(['label' => 'Imunossupressão', 'tone' => 'violet']);
        }

        return [
            'conditions' => $conditions,
            'allergies' => $allergies,
            'risks' => $risks,
            'alerts' => $alerts,
            'badges' => $badges,
            'metrics' => [
                'conditions' => $patient->activeClinicalConditions()->count(),
                'chronic' => $patient->activeClinicalConditions()->chronic()->count(),
                'allergies' => $patient->activeAllergies()->count(),
                'risks' => $patient->activeRiskFactors()->count(),
                'alerts' => $alerts->count(),
            ],
        ];
    }
}
