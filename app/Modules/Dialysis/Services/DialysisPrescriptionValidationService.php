<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Enums\PatientStatus;
use Illuminate\Validation\ValidationException;

class DialysisPrescriptionValidationService
{
    public function patient(Patient $patient): void
    {
        if ((int) $patient->unit_id !== (int) session('current_unit_id') || $patient->status !== PatientStatus::Active->value || ! $patient->active) {
            throw ValidationException::withMessages(['patient_id' => 'Paciente deve estar ativo na unidade atual.']);
        }
    }

    public function parameterAlerts(array $data): array
    {
        $rules = [
            'session_duration_minutes' => [120, 360, 'Duração fora da faixa operacional básica.'],
            'blood_flow_rate' => [100, 600, 'Fluxo sanguíneo fora da faixa operacional básica.'],
            'dialysate_flow_rate' => [300, 1000, 'Fluxo do dialisato fora da faixa operacional básica.'],
            'sodium' => [130, 150, 'Sódio do banho fora da faixa operacional básica.'],
            'potassium' => [0, 5, 'Potássio do banho fora da faixa operacional básica.'],
            'calcium' => [2, 4, 'Cálcio do banho fora da faixa operacional básica.'],
            'bicarbonate' => [20, 40, 'Bicarbonato fora da faixa operacional básica.'],
            'dialysate_temperature' => [35, 38, 'Temperatura do dialisato fora da faixa operacional básica.'],
        ];

        $alerts = [];
        foreach ($rules as $field => [$min, $max, $message]) {
            if (array_key_exists($field, $data) && $data[$field] !== null && ((float) $data[$field] < $min || (float) $data[$field] > $max)) {
                $alerts[$field] = $message;
            }
        }

        return $alerts;
    }
}
