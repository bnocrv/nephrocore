<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use App\Modules\Clinical\Enums\MedicationFrequency;
use App\Modules\Clinical\Enums\MedicationRoute;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\MedicalPrescriptionItemService;
use App\Modules\Clinical\Services\MedicalPrescriptionService;
use App\Modules\Clinical\Services\PrescriptionFinalizeService;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Pharmacy\Services\MedicationReconciliationService;
use App\Modules\Pharmacy\Services\PharmacyDispensationService;
use App\Modules\Pharmacy\Services\PharmacyInterventionService;
use App\Modules\Pharmacy\Services\PharmacyPrescriptionReviewService;
use Illuminate\Database\Seeder;

class PharmacySeeder extends Seeder
{
    public function run(): void
    {
        $this->call([SecuritySeeder::class, InventorySeeder::class]);
        $actor = User::query()->first();
        $unit = Unit::query()->first();
        $patient = Patient::query()->first() ?: ($unit ? Patient::query()->create(['unit_id' => $unit->id, 'full_name' => 'Paciente Farmácia Demo', 'registration_number' => 'PH-DEMO', 'birth_date' => now()->subYears(52), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]) : null);
        $item = InventoryItem::query()->where('medication', true)->first();
        $batch = InventoryBatch::query()->where('item_id', $item?->id)->where('quantity_available', '>', 0)->first();
        if (! $actor || ! $patient || ! $item || ! $batch) {
            return;
        }session(['current_unit_id' => $patient->unit_id]);
        $prescription = app(MedicalPrescriptionService::class)->create($patient, ['title' => 'Prescrição farmácia seed', 'prescription_type' => MedicalPrescriptionType::Medication->value], $actor);
        app(MedicalPrescriptionItemService::class)->create($prescription, ['medication_name' => $item->name, 'dosage' => 1, 'dosage_unit' => 'un', 'route' => MedicationRoute::Oral->value, 'frequency' => MedicationFrequency::OnceDaily->value, 'instructions' => 'Seed farmácia clínica.'], $actor);
        app(PrescriptionFinalizeService::class)->finalize($prescription, $actor);
        $review = $prescription->refresh()->pharmacyReviews()->first();
        if ($review) {
            app(PharmacyPrescriptionReviewService::class)->approve($review, $actor);
        }app(PharmacyDispensationService::class)->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'prescription_id' => $prescription->id, 'dispensation_type' => 'prescription', 'items' => [['inventory_item_id' => $item->id, 'batch_id' => $batch->id, 'quantity' => 1, 'unit_of_measure' => 'un', 'prescribed_item_id' => $prescription->items()->first()->id]]], $actor);
        app(PharmacyInterventionService::class)->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'prescription_id' => $prescription->id, 'review_id' => $review?->id, 'intervention_type' => 'clarification', 'severity' => 'low', 'title' => 'Intervenção leve controlada', 'description' => 'Exemplo de orientação farmacêutica.'], $actor);
        app(MedicationReconciliationService::class)->complete(app(MedicationReconciliationService::class)->create($patient, ['source' => 'patient_report', 'home_medications' => 'Losartana 50mg', 'current_medications' => $item->name, 'discrepancies' => 'Sem divergências críticas.', 'actions_taken' => 'Orientação registrada.'], $actor), $actor);
    }
}
