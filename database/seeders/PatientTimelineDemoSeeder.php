<?php

namespace Database\Seeders;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientTimelineService;
use Illuminate\Database\Seeder;

class PatientTimelineDemoSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PatientTimelineService::class);

        Patient::query()->whereNotNull('unit_id')->limit(3)->get()->each(function (Patient $patient) use ($service): void {
            $service->automatic($patient, [
                'event_type' => 'observation',
                'category' => 'clinical',
                'title' => 'Resumo clínico inicial',
                'summary' => 'Evento demonstrativo controlado para validar a timeline consolidada.',
                'severity' => 'info',
                'visibility' => 'normal',
                'event_occurred_at' => now()->subDays(2),
                'metadata' => ['demo' => true],
            ]);

            $service->automatic($patient, [
                'event_type' => 'alert',
                'category' => 'nursing',
                'title' => 'Alerta assistencial de acompanhamento',
                'summary' => 'Alerta demonstrativo para avaliação operacional.',
                'severity' => 'warning',
                'visibility' => 'restricted',
                'is_important' => true,
                'event_occurred_at' => now()->subDay(),
                'metadata' => ['demo' => true],
            ]);
        });
    }
}
