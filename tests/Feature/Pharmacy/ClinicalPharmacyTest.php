<?php

namespace Tests\Feature\Pharmacy;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use App\Modules\Clinical\Enums\MedicationFrequency;
use App\Modules\Clinical\Enums\MedicationRoute;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\MedicalPrescriptionItemService;
use App\Modules\Clinical\Services\MedicalPrescriptionService;
use App\Modules\Clinical\Services\PrescriptionFinalizeService;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Pharmacy\Enums\PharmacyReviewStatus;
use App\Modules\Pharmacy\Models\PharmacyIntervention;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use App\Modules\Pharmacy\Models\PharmacyPrescriptionReview;
use App\Modules\Pharmacy\Services\MedicationReconciliationService;
use App\Modules\Pharmacy\Services\PharmacyDashboardService;
use App\Modules\Pharmacy\Services\PharmacyDispensationItemService;
use App\Modules\Pharmacy\Services\PharmacyDispensationService;
use App\Modules\Pharmacy\Services\PharmacyPrescriptionReviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClinicalPharmacyTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $pharmacist;

    private Patient $patient;

    private InventoryItem $item;

    private InventoryBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Farmacia'));
        session(['current_unit_id' => $this->unitId]);
        $this->pharmacist = $this->userWithRole('pharmacist');
        $this->patient = Patient::query()->create(['unit_id' => $this->unitId, 'full_name' => 'Paciente Farmacia', 'registration_number' => 'PH-'.uniqid(), 'birth_date' => now()->subYears(45), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
        $location = InventoryLocation::query()->create(['unit_id' => $this->unitId, 'name' => 'Farmacia', 'code' => 'FARM-PH', 'location_type' => InventoryLocationType::Pharmacy->value, 'active' => true]);
        $this->item = InventoryItem::query()->create($this->itemData('Dipirona', 'DIPI'));
        $this->batch = InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $this->item->id, 'location_id' => $location->id, 'batch_number' => 'DIPI-001', 'expiration_date' => today()->addMonths(6), 'quantity_available' => 10, 'unit_cost' => 2, 'status' => InventoryBatchStatus::Available->value]);
    }

    public function test_review_created_on_prescription_finalize_approval_intervention_record_timeline_and_dashboard(): void
    {
        PatientAllergy::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'allergy_type' => AllergyType::Medication->value, 'allergen' => 'Dipirona', 'severity' => AllergySeverity::Severe->value, 'active' => true, 'confirmed' => true, 'requires_alert' => true]);
        $prescription = $this->finalizedPrescription();

        $review = PharmacyPrescriptionReview::query()->where('prescription_id', $prescription->id)->firstOrFail();
        $this->assertTrue($review->has_allergy_alert);
        $this->assertTrue(PharmacyIntervention::query()->where('review_id', $review->id)->exists());
        $this->assertTrue(MedicalRecordEntry::query()->where('entry_type', 'clinical_note')->where('category', 'pharmacy')->exists());
        $this->assertTrue(PatientTimelineEvent::query()->where('patient_id', $this->patient->id)->where('event_type', 'pharmacy_review')->exists());

        app(PharmacyPrescriptionReviewService::class)->approve($review, $this->pharmacist);
        $this->assertSame(PharmacyReviewStatus::ApprovedWithAlerts, $review->refresh()->status);
        $this->assertContains('pharmacy_pending_reviews', app(DashboardOverviewService::class)->getExecutiveMetrics($this->pharmacist)->pluck('key')->all());
    }

    public function test_dispensation_by_batch_stock_trace_return_waste_hd_session_rbac_and_multiunit(): void
    {
        $prescription = $this->finalizedPrescription();
        app(PharmacyPrescriptionReviewService::class)->approve($prescription->pharmacyReviews()->first(), $this->pharmacist);
        $session = HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'session_number' => 'HD-PH', 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value]);

        $dispensation = app(PharmacyDispensationService::class)->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'prescription_id' => $prescription->id, 'hemodialysis_session_id' => $session->id, 'dispensation_type' => 'hemodialysis_session', 'items' => [['inventory_item_id' => $this->item->id, 'batch_id' => $this->batch->id, 'prescribed_item_id' => $prescription->items()->first()->id, 'quantity' => 3, 'unit_of_measure' => 'un']]], $this->pharmacist);
        app(PharmacyDispensationService::class)->dispense($dispensation->load('items'), $this->pharmacist);

        $this->assertSame('7.000', $this->batch->refresh()->quantity_available);
        $this->assertTrue(InventoryMovement::query()->where('patient_id', $this->patient->id)->where('hemodialysis_session_id', $session->id)->where('reference_type', $dispensation->items()->first()::class)->exists());
        $this->assertTrue(InventoryBatchTraceEvent::query()->where('batch_id', $this->batch->id)->whereNotNull('patient_id')->exists());

        $item = $dispensation->items()->first();
        app(PharmacyDispensationItemService::class)->return($item, 1, $this->pharmacist);
        $this->assertSame('8.000', $this->batch->refresh()->quantity_available);
        app(PharmacyDispensationItemService::class)->waste($item->refresh(), 1, 'Ampola quebrada', $this->pharmacist);
        $this->assertSame('7.000', $this->batch->refresh()->quantity_available);
        $this->assertTrue(AuditLog::query()->where('event', 'pharmacy.item_wasted')->exists());

        $this->assertGreaterThanOrEqual(1, app(PharmacyDashboardService::class)->metrics($this->unitId)['today_dispensations']);
        $this->actingAs($this->pharmacist)->withSession(['current_unit_id' => $this->unitId])->get(route('pharmacy.dashboard'))->assertOk();
        $auditor = $this->userWithRole('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('pharmacy.dispensations.index'))->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->post(route('pharmacy.dispensations.store'), ['patient_id' => $this->patient->id])->assertForbidden();
    }

    public function test_expired_or_quarantined_batch_is_blocked_and_reconciliation_completes_record(): void
    {
        $prescription = $this->finalizedPrescription();
        app(PharmacyPrescriptionReviewService::class)->approve($prescription->pharmacyReviews()->first(), $this->pharmacist);
        $expired = InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $this->item->id, 'location_id' => $this->batch->location_id, 'batch_number' => 'EXP-PH', 'expiration_date' => today()->subDay(), 'quantity_available' => 2, 'status' => InventoryBatchStatus::Available->value]);
        $dispensation = app(PharmacyDispensationService::class)->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'prescription_id' => $prescription->id, 'dispensation_type' => 'prescription', 'items' => [['inventory_item_id' => $this->item->id, 'batch_id' => $expired->id, 'quantity' => 1, 'unit_of_measure' => 'un']]], $this->pharmacist);

        $this->expectException(ValidationException::class);
        try {
            app(PharmacyDispensationService::class)->dispense($dispensation->load('items'), $this->pharmacist);
        } finally {
            $reconciliation = app(MedicationReconciliationService::class)->create($this->patient, ['source' => 'patient_report', 'home_medications' => 'Dipirona eventual', 'current_medications' => 'Dipirona prescrita', 'discrepancies' => 'Paciente relata automedicação.', 'actions_taken' => 'Orientado risco.'], $this->pharmacist);
            app(MedicationReconciliationService::class)->complete($reconciliation, $this->pharmacist);
            $this->assertTrue(PharmacyMedicationReconciliation::query()->where('status', 'completed')->exists());
            $this->assertTrue(MedicalRecordEntry::query()->where('entry_type', 'medication_reconciliation')->exists());
        }
    }

    private function finalizedPrescription(): MedicalPrescription
    {
        $prescription = app(MedicalPrescriptionService::class)->create($this->patient, ['title' => 'Prescrição Farmácia'], $this->pharmacist);
        app(MedicalPrescriptionItemService::class)->create($prescription, ['medication_name' => 'Dipirona', 'dosage' => 1, 'dosage_unit' => 'un', 'route' => MedicationRoute::Oral->value, 'frequency' => MedicationFrequency::OnceDaily->value], $this->pharmacist);

        return app(PrescriptionFinalizeService::class)->finalize($prescription, $this->pharmacist);
    }

    private function itemData(string $name, string $code): array
    {
        return ['unit_id' => $this->unitId, 'name' => $name, 'code' => $code, 'item_type' => InventoryItemType::Medication->value, 'unit_of_measure' => InventoryUnitOfMeasure::Unit->value, 'controlled' => true, 'medication' => true, 'dialysis_supply' => false, 'requires_batch' => true, 'requires_expiration' => true, 'minimum_stock' => 2, 'active' => true];
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }

    private function unitData(string $name): array
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'is_active')) {
            $data['is_active'] = true;
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return $data;
    }
}
