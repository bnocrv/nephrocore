<?php

namespace Tests\Feature\Compliance;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\MedicalPrescriptionService;
use App\Modules\Compliance\Enums\DigitalSignatureType;
use App\Modules\Compliance\Models\SignedDocument;
use App\Modules\Compliance\Services\ComplianceDashboardService;
use App\Modules\Compliance\Services\DigitalSignatureService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DigitalSignatureTest extends TestCase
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
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade SIG', 'legal_name' => 'Unidade SIG LTDA', 'tax_id' => '93939393000177', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('unit_user')->insertOrIgnore(['user_id' => $this->doctor->id, 'unit_id' => $this->unitId, 'role_context' => 'doctor', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unitId]);
        $this->patient = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'SIG-001', 'medical_record_number' => 'SIG-001', 'full_name' => 'Paciente Assinatura', 'name' => 'Paciente Assinatura', 'gender' => 'female', 'status' => 'active', 'active' => true, 'is_active' => true]);
    }

    public function test_prepare_sign_validate_download_and_audit_signature_manifest(): void
    {
        Storage::fake('local');
        $prescription = app(MedicalPrescriptionService::class)->create($this->patient, ['title' => 'Prescrição para assinatura', 'prescription_type' => MedicalPrescriptionType::Medication->value], $this->doctor);
        $service = app(DigitalSignatureService::class);
        $signature = $service->prepare($prescription, ['signature_type' => DigitalSignatureType::InternalAttestation->value], $this->doctor);
        $signed = $service->sign($signature, $this->doctor, ['signer_document' => '12345678900']);

        $document = SignedDocument::query()->where('digital_signature_request_id', $signed->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        Storage::disk('local')->assertExists($document->manifest_path);

        $this->assertSame('signed', $signed->status);
        $this->assertNotNull($signed->document_hash);
        $this->assertNotNull($signed->signature_hash);
        $this->assertDatabaseHas('audit_logs', ['event' => 'digital_signatures.signed', 'auditable_id' => $signed->id]);

        $service->validateSignedDocument($document);
        $this->assertSame('valid', $document->fresh()->validation_status);

        $this->actingAs($this->doctor)->withSession(['current_unit_id' => $this->unitId])->get(route('compliance.signed-documents.download', $document))->assertOk();
        $this->actingAs($this->doctor)->withSession(['current_unit_id' => $this->unitId])->get(route('compliance.signed-documents.manifest', $document))->assertOk();

        $dashboard = app(ComplianceDashboardService::class)->dashboard();
        $this->assertSame(1, $dashboard['signatureSigned']);
        $this->assertSame(1, $dashboard['signedDocuments']);
    }

    public function test_signed_clinical_record_cannot_be_updated_and_rbac_blocks_operator_sign(): void
    {
        Storage::fake('local');
        $prescription = app(MedicalPrescriptionService::class)->create($this->patient, ['title' => 'Bloqueio por assinatura', 'prescription_type' => MedicalPrescriptionType::Medication->value], $this->doctor);
        $signature = app(DigitalSignatureService::class)->prepare($prescription, ['signature_type' => DigitalSignatureType::InternalAttestation->value], $this->doctor);
        app(DigitalSignatureService::class)->sign($signature, $this->doctor);

        try {
            app(MedicalPrescriptionService::class)->update($prescription->fresh(), ['title' => 'Tentativa indevida'], $this->doctor);
            $this->fail('Signed prescription should block updates.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $operator = $this->userWithRole('operator');
        DB::table('unit_user')->insertOrIgnore(['user_id' => $operator->id, 'unit_id' => $this->unitId, 'role_context' => 'operator', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $other = app(MedicalPrescriptionService::class)->create($this->patient, ['title' => 'Assinatura pendente', 'prescription_type' => MedicalPrescriptionType::Medication->value], $this->doctor);
        $pending = app(DigitalSignatureService::class)->prepare($other, ['signature_type' => DigitalSignatureType::InternalAttestation->value, 'signer_id' => $this->doctor->id], $this->doctor);

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])->patch(route('compliance.digital-signatures.sign', $pending))->assertForbidden();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);

        return $user;
    }
}
