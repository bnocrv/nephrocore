<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientTimelineExportService
{
    public function __construct(private readonly PatientTimelineQueryService $query) {}

    public function csv(Patient $patient, User $user, array $filters = []): StreamedResponse
    {
        $filename = 'timeline-'.$patient->id.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($patient, $user, $filters): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['data', 'categoria', 'tipo', 'titulo', 'severidade', 'origem', 'criado_por']);

            $this->query->query($patient, $user, $filters)
                ->latestFirst()
                ->chunk(200, function ($events) use ($handle): void {
                    foreach ($events as $event) {
                        fputcsv($handle, [
                            $event->event_occurred_at?->format('Y-m-d H:i:s'),
                            $event->human_category,
                            $event->typeLabel(),
                            $event->title,
                            $event->human_severity,
                            $event->display_source,
                            $event->createdBy?->full_name ?? $event->createdBy?->name ?? '-',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function printData(Patient $patient, User $user, array $filters = []): array
    {
        $events = $this->query->query($patient, $user, $filters)->latestFirst()->limit(500)->get();

        return [
            'patient' => $patient,
            'events' => $events,
            'groupedEvents' => $this->query->grouped($events, $filters['group_by'] ?? 'day'),
            'filters' => $filters,
            'generatedAt' => now(),
        ];
    }
}
