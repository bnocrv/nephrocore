<?php

namespace Tests\Feature\Clinical;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientDocumentCategory;
use App\Modules\Clinical\Services\PatientRegistrationService;
use Database\Seeders\PatientDocumentCategorySeeder;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PatientDocumentManagementTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(PatientDocumentCategorySeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Documentos', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_upload_document_uses_private_storage_and_audit(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.documents.store', $patient), $this->payload())
            ->assertRedirect();

        $document = PatientDocument::query()->with('currentVersion')->firstOrFail();

        $this->assertSame('pending_review', $document->status);
        $this->assertStringStartsWith('patient-documents/'.$this->unitId.'/', $document->currentVersion->path);
        Storage::disk('local')->assertExists($document->currentVersion->path);
        $this->assertTrue(AuditLog::query()->where('event', 'patient_documents.created')->exists());
    }

    public function test_download_authorized_and_denied_for_sensitive_document(): void
    {
        $doctor = $this->userWithRole('doctor');
        $nurse = $this->userWithRole('nurse');
        $patient = $this->patient();
        $document = $this->document($doctor, $patient, ['confidentiality_level' => 'sensitive']);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.documents.download', [$patient, $document]))
            ->assertOk();

        $this->actingAs($nurse)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.documents.download', [$patient, $document]))
            ->assertForbidden();

        $this->assertTrue(AuditLog::query()->where('event', 'patient_documents.sensitive_accessed')->exists());
    }

    public function test_document_access_is_blocked_when_current_unit_differs(): void
    {
        $doctor = $this->userWithRole('doctor');
        $otherUnit = DB::table('units')->insertGetId(['name' => 'Outra Unidade Documento', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $patient = $this->patient();
        $document = $this->document($doctor, $patient);

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $otherUnit])
            ->get(route('clinical.patients.documents.show', [$patient, $document]))
            ->assertForbidden();
    }

    public function test_versioning_approval_and_rejection_work(): void
    {
        $doctor = $this->userWithRole('doctor');
        $administrator = $this->userWithRole('administrator');
        $patient = $this->patient();
        $document = $this->document($doctor, $patient);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.documents.versions.store', [$patient, $document]), [
                'file' => UploadedFile::fake()->create('nova-versao.pdf', 120, 'application/pdf'),
                'notes' => 'Substituição controlada',
            ])->assertRedirect();

        $this->assertSame(2, $document->refresh()->currentVersion->version_number);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.documents.approve', [$patient, $document]))
            ->assertRedirect();
        $this->assertSame('approved', $document->refresh()->status);

        $this->actingAs($administrator)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.documents.reject', [$patient, $document]), ['rejection_reason' => 'Documento ilegível'])
            ->assertRedirect();
        $this->assertSame('rejected', $document->refresh()->status);
    }

    public function test_expired_multiunit_rbac_and_dashboard(): void
    {
        $doctor = $this->userWithRole('doctor');
        $inventory = $this->userWithRole('inventory_manager');
        $patient = $this->patient();
        $document = $this->document($doctor, $patient, ['expires_at' => now()->subDay()->toDateString()]);

        $this->actingAs($inventory)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.documents.index', $patient))
            ->assertForbidden();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.documents.index', $patient))
            ->assertOk()
            ->assertSee('Vencidos');

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Documentos pendentes')
            ->assertSee('Documentos vencidos');

        $this->assertTrue($document->refresh()->is_expired);
    }

    public function test_patient_show_contains_document_section(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $this->document($doctor, $patient);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.show', $patient))
            ->assertOk()
            ->assertSee('Documentos do Paciente')
            ->assertSee('Ver documentos');
    }

    private function document(User $actor, Patient $patient, array $overrides = []): PatientDocument
    {
        $this->actingAs($actor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.documents.store', $patient), $this->payload($overrides))
            ->assertRedirect();

        return PatientDocument::query()->latest()->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => PatientDocumentCategory::query()->where('slug', 'documento-de-identificacao')->value('id'),
            'title' => 'RG do paciente',
            'document_type' => 'identity',
            'confidentiality_level' => 'normal',
            'issued_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
            'file' => UploadedFile::fake()->create('rg-paciente.pdf', 100, 'application/pdf'),
        ], $overrides);
    }

    private function patient(): Patient
    {
        $registration = app(PatientRegistrationService::class)->generate($this->unitId);

        return Patient::query()->create([
            'unit_id' => $this->unitId,
            'registration_number' => $registration,
            'medical_record_number' => $registration,
            'full_name' => 'Paciente Documento',
            'name' => 'Paciente Documento',
            'birth_date' => '1975-01-01',
            'gender' => 'female',
            'status' => 'active',
            'active' => true,
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }
}
