<?php

namespace App\Modules\NursingSAE\NANDA\Services;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NANDA\Enums\NandaSuggestionStrength;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;

class NandaSuggestionService
{
    public function suggestForRecord(NursingSAERecord $record): array
    {
        $record->load(['history', 'riskAssessments', 'session.incidents', 'session.measurements', 'session.indicator']);

        return $this->suggestFromContext($this->context($record));
    }

    public function suggestFromContext(array $context): array
    {
        $rules = [
            'NHD-010' => [['key' => 'hypotension', 'score' => 40, 'evidence' => 'Hipotensão ou oscilação pressórica identificada'], ['key' => 'hemodynamic_risk', 'score' => 30, 'evidence' => 'Risco hemodinâmico alto/crítico']],
            'NHD-002' => [['key' => 'bleeding', 'score' => 40, 'evidence' => 'Sangramento ou risco de sangramento no acesso']],
            'NHD-001' => [['key' => 'infection', 'score' => 40, 'evidence' => 'Febre, sinais flogísticos ou risco de infecção']],
            'NHD-004' => [['key' => 'fluid_overload', 'score' => 40, 'evidence' => 'Ganho interdialítico/volume excessivo sugerido']],
            'NHD-003' => [['key' => 'fall', 'score' => 40, 'evidence' => 'Queda prévia ou risco de queda']],
            'NHD-011' => [['key' => 'electrolyte', 'score' => 40, 'evidence' => 'Alerta ou contexto de desequilíbrio eletrolítico']],
            'NHD-008' => [['key' => 'skin', 'score' => 25, 'evidence' => 'Alteração de pele ou acesso descrita']],
            'NHD-006' => [['key' => 'anxiety', 'score' => 25, 'evidence' => 'Ansiedade registrada no histórico']],
        ];
        $out = [];
        foreach ($rules as $code => $ruleSet) {
            $score = 0;
            $e = [];
            foreach ($ruleSet as $rule) {
                if (! empty($context[$rule['key']])) {
                    $score += $rule['score'];
                    $e[] = $rule['evidence'];
                }
            } if (! empty($context['recurrence']) && $score > 0) {
                $score += 20;
                $e[] = 'Recorrência no contexto clínico';
            } if ($score > 0 && $d = NandaDiagnosis::query()->with('indicators')->where('code', $code)->first()) {
                $out[] = ['diagnosis' => $d, 'score' => min($score, 100), 'strength' => NandaSuggestionStrength::fromScore($score)->value, 'evidence' => $e, 'compatible_indicators' => $d->indicators->take(5)->values()->all(), 'care_plan' => app(NandaCarePlanSuggestionService::class)->forDiagnosis($d)];
            }
        }
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $out;
    }

    private function context(NursingSAERecord $record): array
    {
        $history = strtolower(implode(' ', array_filter([$record->history?->main_complaint, $record->history?->clinical_history, $record->history?->vascular_access_notes, $record->history?->risk_notes])));
        $measurements = $record->session?->measurements ?? collect();
        $lowBp = $measurements->where('systolic_bp', '<', 90)->count() > 0 || ($record->session?->pre_systolic_bp && $record->session->pre_systolic_bp < 90);

        return ['hypotension' => $lowBp || str_contains($history, 'hipotens'), 'bleeding' => str_contains($history, 'sangr') || $record->riskAssessments->contains('risk_type', 'bleeding'), 'infection' => str_contains($history, 'febre') || str_contains($history, 'flog') || $record->riskAssessments->contains('risk_type', 'infection'), 'fluid_overload' => str_contains($history, 'edema') || str_contains($history, 'ganho'), 'fall' => $record->riskAssessments->contains('risk_type', 'fall'), 'electrolyte' => str_contains($history, 'potáss') || str_contains($history, 'eletrol'), 'skin' => str_contains($history, 'pele') || str_contains($history, 'lesão'), 'anxiety' => str_contains($history, 'ansiedade') || str_contains($history, 'medo'), 'hemodynamic_risk' => $record->riskAssessments->where('risk_type', 'hemodynamic_instability')->whereIn('classification', ['high', 'critical'])->isNotEmpty(), 'recurrence' => ($record->session?->incidents?->count() ?? 0) > 1];
    }
}
