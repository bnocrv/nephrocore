<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Models\MedicalSoapNote;
use Illuminate\Support\Str;

class MedicalSoapNoteSummaryService
{
    public function content(MedicalSoapNote $note): string
    {
        $sections = [
            'Subjetivo' => $note->subjective,
            'Objetivo' => $note->objective,
            'Avaliação' => $note->assessment,
            'Plano' => $note->plan,
            'Queixa principal' => $note->main_complaint,
            'Exame físico' => $note->physical_exam,
            'Impressão clínica' => $note->clinical_impression,
            'Conduta' => $note->conduct,
            'Follow-up' => $note->follow_up_plan,
        ];

        return collect($sections)
            ->filter(fn (?string $value): bool => filled($value))
            ->map(fn (string $value, string $label): string => "{$label}:\n{$value}")
            ->implode("\n\n");
    }

    public function timelineSummary(MedicalSoapNote $note): string
    {
        $summary = $note->assessment ?: $note->plan ?: $note->main_complaint ?: $note->title ?: 'Evolução médica SOAP';

        return Str::limit(strip_tags($summary), 180);
    }

    public function alertTone(MedicalSoapNote $note): string
    {
        if ($note->has_critical_alert || $note->confidentiality_level === SoapNoteConfidentiality::Confidential->value) {
            return 'critical';
        }

        if ($note->is_important || $note->requires_follow_up) {
            return 'warning';
        }

        return 'info';
    }
}
