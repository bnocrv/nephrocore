<?php

namespace App\Modules\ClinicalProtocols\Services;

use App\Modules\Clinical\Models\Patient;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocol;
use App\Modules\Dialysis\Models\HemodialysisSession;

class ClinicalRecommendationService
{
    public function make(ClinicalProtocol $protocol, Patient $patient, ?HemodialysisSession $session, array $matchedRules, array $context): array
    {
        $template = $protocol->recommendation_template ?? [];
        $actions = $template['actions'] ?? ['Realizar revisão clínica e definir conduta profissional.'];
        $summary = $template['summary'] ?? "Avaliar protocolo {$protocol->name} para {$patient->display_name}.";
        $detail = $template['detail'] ?? implode(' ', $actions);
        $evidence = collect($matchedRules)->map(fn (array $rule): array => [
            'metric' => $rule['metric'] ?? $rule['rule_type'],
            'actual' => $rule['actual'] ?? null,
            'operator' => $rule['operator'] ?? null,
            'threshold' => $rule['threshold'] ?? null,
        ])->values()->all();

        return [
            'summary' => $summary,
            'detail' => $detail,
            'justification' => $template['justification'] ?? 'Regras clínicas configuradas foram satisfeitas e exigem validação profissional antes de qualquer conduta.',
            'evidence' => $evidence,
            'actions' => $actions,
            'task_type' => $template['task_type'] ?? 'medical_review',
            'task_title' => $template['task_title'] ?? "Revisar {$protocol->name}",
            'task_description' => $template['task_description'] ?? $detail,
            'context' => [
                'patient_id' => $patient->id,
                'session_id' => $session?->id,
                'protocol_code' => $protocol->code,
                'used_context_keys' => array_keys($context),
            ],
        ];
    }
}
