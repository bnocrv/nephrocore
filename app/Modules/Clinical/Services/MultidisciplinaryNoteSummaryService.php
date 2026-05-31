<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use Illuminate\Support\Str;

class MultidisciplinaryNoteSummaryService
{
    public function content(MultidisciplinaryNote $note): string
    {
        $sections = [
            'Disciplina' => $note->display_discipline,
            'Resumo subjetivo' => $note->subjective_summary,
            'Achados objetivos' => $note->objective_findings,
            'Avaliação' => $note->assessment,
            'Plano' => $note->plan,
            'Notas profissionais' => $note->professional_notes,
            'Follow-up' => $note->follow_up_reason,
        ];

        $structured = collect($note->structured_data ?? [])
            ->filter(fn ($value): bool => filled($value))
            ->map(fn ($value, string $key): string => $this->fieldLabel($note->discipline, $key).":\n{$value}")
            ->implode("\n\n");

        $base = collect($sections)
            ->filter(fn (?string $value): bool => filled($value))
            ->map(fn (string $value, string $label): string => "{$label}:\n{$value}")
            ->implode("\n\n");

        return trim($base.($structured ? "\n\nCampos estruturados:\n\n{$structured}" : ''));
    }

    public function timelineSummary(MultidisciplinaryNote $note): string
    {
        return Str::limit(strip_tags($note->assessment ?: $note->plan ?: $note->professional_notes ?: $note->title ?: $note->display_discipline), 180);
    }

    public function alertTone(MultidisciplinaryNote $note): string
    {
        if ($note->confidentiality_level === MultidisciplinaryNoteConfidentiality::Confidential->value) {
            return 'critical';
        }

        return $note->is_important || $note->requires_follow_up ? 'warning' : 'info';
    }

    public function fieldLabel(string $discipline, string $field): string
    {
        return MultidisciplinaryDiscipline::tryFrom($discipline)?->fields()[$field] ?? str($field)->replace('_', ' ')->headline()->toString();
    }
}
