<?php

namespace Database\Seeders;

use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionStatus;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Clinical\Enums\RiskFactorType;
use App\Modules\Clinical\Enums\RiskSeverity;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Models\PatientClinicalCondition;
use App\Modules\Clinical\Models\PatientRiskFactor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClinicalConditionsDemoSeeder extends Seeder
{
    public function run(): void
    {
        Patient::query()->whereNotNull('unit_id')->limit(3)->get()->each(function (Patient $patient, int $index): void {
            PatientClinicalCondition::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'condition_type' => ClinicalConditionType::Hypertension->value,
                'name' => 'Hipertensão arterial sistêmica',
            ], [
                'uuid' => (string) Str::uuid(),
                'unit_id' => $patient->unit_id,
                'cid10_code' => 'I10',
                'cid10_description' => 'Hipertensão essencial',
                'status' => ClinicalConditionStatus::Controlled->value,
                'severity' => ClinicalConditionSeverity::Moderate->value,
                'is_chronic' => true,
                'requires_alert' => false,
                'diagnosed_at' => now()->subYears(6)->toDateString(),
                'clinical_notes' => 'Acompanhamento longitudinal sem inferência diagnóstica automática.',
            ]);

            PatientClinicalCondition::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'condition_type' => ClinicalConditionType::Diabetes->value,
                'name' => 'Diabetes mellitus tipo 2',
            ], [
                'uuid' => (string) Str::uuid(),
                'unit_id' => $patient->unit_id,
                'cid10_code' => 'E11',
                'status' => ClinicalConditionStatus::Monitoring->value,
                'severity' => ClinicalConditionSeverity::Moderate->value,
                'is_chronic' => true,
                'requires_alert' => $index === 0,
                'diagnosed_at' => now()->subYears(4)->toDateString(),
            ]);

            PatientClinicalCondition::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'condition_type' => ClinicalConditionType::ChronicKidneyDisease->value,
                'name' => 'Doença renal crônica',
            ], [
                'uuid' => (string) Str::uuid(),
                'unit_id' => $patient->unit_id,
                'cid10_code' => 'N18',
                'status' => ClinicalConditionStatus::Active->value,
                'severity' => $index === 0 ? ClinicalConditionSeverity::Severe->value : ClinicalConditionSeverity::Moderate->value,
                'is_chronic' => true,
                'requires_alert' => $index === 0,
            ]);

            PatientAllergy::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'allergy_type' => AllergyType::Medication->value,
                'allergen' => $index === 0 ? 'Dipirona' : 'Penicilina',
            ], [
                'uuid' => (string) Str::uuid(),
                'unit_id' => $patient->unit_id,
                'severity' => $index === 0 ? AllergySeverity::Severe->value : AllergySeverity::Moderate->value,
                'confirmed' => true,
                'requires_alert' => true,
                'reaction_description' => 'Registro demonstrativo de alergia medicamentosa.',
                'precautions' => 'Checar alergias antes de prescrição futura.',
            ]);

            PatientRiskFactor::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'risk_factor_type' => RiskFactorType::CardiovascularRisk->value,
                'title' => 'Risco cardiovascular aumentado',
            ], [
                'uuid' => (string) Str::uuid(),
                'unit_id' => $patient->unit_id,
                'severity' => $index === 0 ? RiskSeverity::High->value : RiskSeverity::Moderate->value,
                'recommendations' => 'Acompanhamento clínico periódico e revisão de fatores modificáveis.',
            ]);

            PatientRiskFactor::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'risk_factor_type' => $index === 1 ? RiskFactorType::ExSmoker->value : RiskFactorType::Smoker->value,
                'title' => $index === 1 ? 'Ex-tabagista' : 'Tabagismo',
            ], [
                'uuid' => (string) Str::uuid(),
                'unit_id' => $patient->unit_id,
                'severity' => RiskSeverity::Moderate->value,
                'recommendations' => 'Registrar orientação assistencial e acompanhar evolução.',
            ]);
        });
    }
}
