<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\MedicationRoute;
use App\Modules\Clinical\Models\MedicalPrescription;

class PrescriptionSummaryService
{
    public function content(MedicalPrescription $prescription): string
    {
        $lines = $prescription->items()->orderBy('id')->get()->map(function ($item): string {
            $route = MedicationRoute::tryFrom((string) $item->route)?->label() ?? $item->route;

            return "- {$item->medication_name}: {$item->formatted_dosage}, {$item->formatted_frequency}, via {$route}".($item->duration_value ? ", por {$item->duration_value} {$item->duration_unit}" : '').($item->instructions ? "\n  Orientações: {$item->instructions}" : '');
        })->implode("\n");

        return trim(($prescription->title ?: 'Prescrição médica')."\n\n".$lines."\n\nInstruções gerais:\n".($prescription->general_instructions ?: 'Sem instruções gerais.'));
    }

    public function alertSummary(MedicalPrescription $prescription): ?string
    {
        $alerts = $prescription->items()->where(fn ($q) => $q->where('has_allergy_alert', true)->orWhere('has_dosage_alert', true)->orWhere('has_interaction_alert', true))->pluck('alert_summary')->filter();

        return $alerts->isNotEmpty() ? $alerts->implode("\n") : null;
    }
}
