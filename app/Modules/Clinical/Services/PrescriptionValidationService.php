<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;

class PrescriptionValidationService
{
    public function validateItem(Patient $patient, array $data, ?MedicalPrescription $prescription = null): array
    {
        $alerts = [];
        $needle = mb_strtolower(trim(($data['medication_name'] ?? '').' '.($data['generic_name'] ?? '')));

        foreach ($patient->activeAllergies()->get() as $allergy) {
            if (str_contains($needle, mb_strtolower($allergy->allergen)) || filled($allergy->category) && str_contains($needle, mb_strtolower($allergy->category))) {
                $alerts[] = 'Alergia registrada: '.$allergy->allergen;
            }
        }

        if (is_numeric($data['dosage'] ?? null) && (float) $data['dosage'] <= 0) {
            $alerts[] = 'Dose suspeita: valor menor ou igual a zero.';
        }

        if (is_numeric($data['dosage'] ?? null) && (float) $data['dosage'] > 10000) {
            $alerts[] = 'Dose suspeita: valor muito elevado, revisar unidade e concentração.';
        }

        if ($prescription?->items()->where('status', 'active')->whereRaw('lower(medication_name) = ?', [mb_strtolower((string) ($data['medication_name'] ?? ''))])->exists()) {
            $alerts[] = 'Duplicidade simples: medicamento já consta ativo nesta prescrição.';
        }

        return [
            'has_allergy_alert' => collect($alerts)->contains(fn (string $alert) => str_starts_with($alert, 'Alergia')),
            'has_dosage_alert' => collect($alerts)->contains(fn (string $alert) => str_starts_with($alert, 'Dose')),
            'has_interaction_alert' => false,
            'alert_summary' => $alerts ? implode("\n", $alerts) : null,
        ];
    }
}
