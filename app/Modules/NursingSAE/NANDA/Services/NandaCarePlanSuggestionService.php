<?php

namespace App\Modules\NursingSAE\NANDA\Services;

use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;

class NandaCarePlanSuggestionService
{
    public function forDiagnosis(NandaDiagnosis $diagnosis): array
    {
        $items = $diagnosis->metadata_json['care_plan'] ?? ['avaliar condição de enfermagem', 'registrar evolução', 'reavaliar resposta'];

        return ['goal' => "Controlar ou reduzir impacto de {$diagnosis->title}", 'expected_outcome' => 'Paciente mantém estabilidade clínica e sinais monitorados conforme plano.', 'priority' => $diagnosis->diagnostic_type === 'risk' ? 'high' : 'medium', 'interventions' => collect($items)->map(fn ($i) => ['intervention' => $i, 'frequency' => 'por sessão', 'instructions' => 'Registrar resposta e comunicar alterações relevantes.'])->all()];
    }
}
