<?php

namespace App\Modules\NursingSAE\NIC\Services;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NIC\Enums\NicMappingStrength;
use App\Modules\NursingSAE\NIC\Models\NandaNicMapping;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Illuminate\Support\Collection;

class NicSuggestionService
{
    public function suggestForRecord(NursingSAERecord $record): Collection
    {
        $record->load(['diagnoses.nandaDiagnosis', 'riskAssessments', 'session.measurements', 'session.incidents', 'prescriptions.nicLink']);
        $suggestions = collect();
        foreach ($record->diagnoses as $diagnosis) {
            if (! $diagnosis->nanda_diagnosis_id) {
                continue;
            }
            $mappings = NandaNicMapping::query()->with('intervention.activities')->where('nanda_diagnosis_id', $diagnosis->nanda_diagnosis_id)->where('active', true)->get();
            foreach ($mappings as $mapping) {
                $score = NicMappingStrength::tryFrom((string) $mapping->strength)?->score() ?? 20;
                $evidence = ["Mapeamento NANDA {$diagnosis->nanda_code} ({$mapping->display_strength})"];
                $this->applyContextScore($record, $mapping->intervention, $score, $evidence);
                $suggestions->push($this->payload($mapping->intervention, $score, $evidence, $diagnosis, $mapping->strength));
            }
        }

        return $suggestions->sortByDesc('score')->unique('intervention.id')->values();
    }

    private function applyContextScore(NursingSAERecord $record, NicIntervention $intervention, int &$score, array &$evidence): void
    {
        $title = str($intervention->title)->lower()->toString();
        $risks = $record->riskAssessments;
        if ($risks->whereIn('classification', ['high', 'critical'])->isNotEmpty()) {
            $score += 30;
            $evidence[] = 'Risco SAE alto/crítico ativo';
        }
        if ($record->session?->incidents?->isNotEmpty()) {
            $score += 25;
            $evidence[] = 'Intercorrência ou evento crítico relacionado à sessão';
        }
        if ($record->session?->measurements?->where('systolic_bp', '<', 90)->count() >= 2 && str_contains($title, 'hipotensão')) {
            $score += 20;
            $evidence[] = 'Hipotensão recorrente em medições HD';
        }
        $keywords = implode(' ', $intervention->keywords_json ?? []);
        if (str($keywords)->contains(['hemodialise', 'acesso', 'dialise']) || str_contains($title, 'acesso') || str_contains($title, 'hemodinâmica')) {
            $score += 10;
            $evidence[] = 'Contexto HD compatível';
        }
    }

    private function payload(NicIntervention $intervention, int $score, array $evidence, $diagnosis, string $strength): array
    {
        return ['intervention' => $intervention, 'score' => $score, 'strength' => $score >= 70 ? 'strong' : ($score >= 45 ? 'moderate' : 'weak'), 'mapping_strength' => $strength, 'evidence' => $evidence, 'nanda_diagnosis' => ['id' => $diagnosis->nanda_diagnosis_id, 'code' => $diagnosis->nanda_code, 'title' => $diagnosis->nanda_title ?: $diagnosis->title], 'recommended_activities' => $intervention->activities->where('active', true)->values()->map(fn ($a) => ['id' => $a->id, 'description' => $a->description, 'activity_type' => $a->activity_type, 'default_frequency' => $a->default_frequency, 'default_shift' => $a->default_shift, 'requires_check' => $a->requires_check])->all(), 'justification' => 'Sugestão baseada em diagnóstico NANDA confirmado e contexto assistencial SAE/HD.'];
    }
}
