<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use App\Modules\Clinical\Enums\MedicationFrequency;
use App\Modules\Clinical\Enums\MedicationRoute;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\MedicalPrescriptionItemService;
use App\Modules\Clinical\Services\MedicalPrescriptionService;
use App\Modules\Clinical\Services\PatientAllergyService;
use App\Modules\Clinical\Services\PrescriptionFinalizeService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MedicalPrescriptionTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;

    private Patient $patient;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->doctor = $this->userWithRole('doctor');
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade RX', 'legal_name' => 'Unidade RX LTDA', 'tax_id' => '96969696000166', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('unit_user')->insertOrIgnore(['user_id' => $this->doctor->id, 'unit_id' => $this->unitId, 'role_context' => 'doctor', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unitId]);
        $this->patient = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'RX-001', 'medical_record_number' => 'RX-001', 'full_name' => 'Paciente Prescrição', 'name' => 'Paciente Prescrição', 'gender' => 'female', 'status' => 'active', 'active' => true, 'is_active' => true]);
    }

    public function test_creates_items_finalizes_and_generates_alerts_entry_timeline_and_audit(): void
    {
        app(PatientAllergyService::class)->create($this->patient, ['allergy_type' => AllergyType::Medication->value, 'allergen' => 'Dipirona', 'severity' => AllergySeverity::Severe->value, 'confirmed' => true], $this->doctor);
        $rx = app(MedicalPrescriptionService::class)->create($this->patient, ['title' => 'Prescrição clínica', 'prescription_type' => MedicalPrescriptionType::Medication->value, 'is_important' => true], $this->doctor);
        $item = app(MedicalPrescriptionItemService::class)->create($rx, ['medication_name' => 'Dipirona', 'generic_name' => 'Dipirona', 'dosage' => '500', 'dosage_unit' => 'mg', 'route' => MedicationRoute::Oral->value, 'frequency' => MedicationFrequency::Every6Hours->value], $this->doctor);
        app(PrescriptionFinalizeService::class)->finalize($rx->refresh(), $this->doctor);

        $this->assertTrue($item->fresh()->has_allergy_alert);
        $this->assertTrue($rx->fresh()->has_alert);
        $this->assertDatabaseHas('medical_record_entries', ['id' => $rx->fresh()->medical_record_entry_id, 'entry_type' => 'prescription_preparation']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Prescrição médica finalizada']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Alerta clínico em prescrição']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'medical_prescriptions.finalized', 'auditable_id' => $rx->id]);
    }

    public function test_finalized_prescription_cannot_be_edited_and_can_be_suspended_cancelled(): void
    {
        $rx = app(MedicalPrescriptionService::class)->create($this->patient, ['prescription_type' => MedicalPrescriptionType::Medication->value], $this->doctor);
        app(MedicalPrescriptionItemService::class)->create($rx, ['medication_name' => 'Losartana', 'dosage' => '50', 'dosage_unit' => 'mg', 'route' => MedicationRoute::Oral->value, 'frequency' => MedicationFrequency::OnceDaily->value], $this->doctor);
        app(PrescriptionFinalizeService::class)->finalize($rx, $this->doctor);

        try {
            app(MedicalPrescriptionService::class)->update($rx->fresh(), ['title' => 'Tentativa'], $this->doctor);
            $this->fail('Finalized prescription should not be editable.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        app(MedicalPrescriptionService::class)->suspend($rx->fresh(), 'Revisão clínica', $this->doctor);
        $this->assertSame(MedicalPrescriptionStatus::Suspended->value, $rx->fresh()->status);
        app(MedicalPrescriptionService::class)->cancel($rx->fresh(), 'Cancelamento administrativo', $this->doctor);
        $this->assertSame(MedicalPrescriptionStatus::Cancelled->value, $rx->fresh()->status);
    }

    public function test_rbac_dashboard_and_locked_record(): void
    {
        $nurse = $this->userWithRole('nurse');
        DB::table('unit_user')->insertOrIgnore(['user_id' => $nurse->id, 'unit_id' => $this->unitId, 'role_context' => 'nurse', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($nurse)->post(route('clinical.patients.medical-record.prescriptions.store', $this->patient), ['prescription_type' => MedicalPrescriptionType::Medication->value])->assertForbidden();

        $rx = MedicalPrescription::query()->create(['unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'medical_record_id' => app(MedicalPrescriptionService::class)->openMedicalRecordFor($this->patient)->id, 'prescription_number' => 'RX-DASH-001', 'status' => MedicalPrescriptionStatus::Finalized->value, 'prescription_type' => MedicalPrescriptionType::Medication->value, 'prescribed_at' => now(), 'finalized_at' => now(), 'finalized_by' => $this->doctor->id, 'has_alert' => true, 'created_by' => $this->doctor->id, 'updated_by' => $this->doctor->id]);
        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->doctor)->keyBy('key');
        $this->assertSame('1', $metrics['rx_recent']['value']);
        $this->assertSame('1', $metrics['rx_alerts']['value']);

        $other = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'RX-LOCK', 'medical_record_number' => 'RX-LOCK', 'full_name' => 'Paciente Bloqueado', 'name' => 'Paciente Bloqueado', 'status' => 'active', 'active' => true, 'is_active' => true]);
        ElectronicMedicalRecord::query()->create(['unit_id' => $this->unitId, 'patient_id' => $other->id, 'record_number' => 'RX-LOCK', 'status' => 'closed', 'opened_at' => now()->subDay(), 'closed_at' => now()]);
        $this->expectException(ValidationException::class);
        app(MedicalPrescriptionService::class)->create($other, ['prescription_type' => MedicalPrescriptionType::Medication->value], $this->doctor);
        $this->assertDatabaseHas('medical_prescriptions', ['id' => $rx->id]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);

        return $user;
    }
}
