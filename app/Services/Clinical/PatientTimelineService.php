<?php

namespace App\Services\Clinical;

use App\Models\Base\Patient;
use Illuminate\Support\Collection;

class PatientTimelineService
{
    public function forPatient(Patient $patient): Collection
    {
        $evolutions = $patient->clinicalEvolutions->map(fn ($evolution): array => [
            'date' => $evolution->created_at,
            'type' => 'Evolucao',
            'title' => $evolution->evolution_type?->label() ?? $evolution->evolution_type,
            'description' => str($evolution->content)->limit(180)->toString(),
        ]);

        $exams = $patient->exams->map(fn ($exam): array => [
            'date' => $exam->requested_at ?? $exam->created_at,
            'type' => 'Exame',
            'title' => $exam->name,
            'description' => 'Status: '.$exam->status,
        ]);

        $prescriptions = $patient->prescriptions->map(fn ($prescription): array => [
            'date' => $prescription->prescribed_at ?? $prescription->created_at,
            'type' => 'Prescricao',
            'title' => 'Prescricao '.$prescription->status,
            'description' => $prescription->notes ?: 'Sem observacoes adicionais.',
        ]);

        $sessions = $patient->dialysisSessions->map(fn ($session): array => [
            'date' => $session->started_at ?? $session->created_at,
            'type' => 'Dialise',
            'title' => 'Sessao de dialise',
            'description' => 'Status: '.$session->status,
        ]);

        return $evolutions
            ->merge($exams)
            ->merge($prescriptions)
            ->merge($sessions)
            ->filter(fn (array $item): bool => $item['date'] !== null)
            ->sortByDesc('date')
            ->values();
    }
}
