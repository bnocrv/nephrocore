<?php

namespace Tests\Feature\Clinical;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\PatientRegistrationService;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PatientContactManagementTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade Contatos', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_contact_can_be_created_edited_viewed_and_searched(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.contacts.store', $patient), $this->payload([
                'full_name' => 'Maria Contato Clínico',
                'is_emergency_contact' => true,
                'is_legal_responsible' => true,
                'can_receive_clinical_info' => true,
                'sensitive_notes' => 'Nota sensível controlada',
            ]))
            ->assertRedirect();

        $contact = PatientContact::query()->where('full_name', 'Maria Contato Clínico')->firstOrFail();
        $this->assertTrue($contact->active);
        $this->assertTrue($contact->contact_allowed);
        $this->assertTrue($contact->can_receive_clinical_info);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $patient->id, 'title' => 'Contato cadastrado']);
        $this->assertTrue(AuditLog::query()->where('event', 'patient_contacts.created')->exists());

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.contacts.show', [$patient, $contact]))
            ->assertOk()
            ->assertSee('Maria Contato Clínico')
            ->assertSee('Nota sensível controlada');

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->put(route('clinical.patients.contacts.update', [$patient, $contact]), $this->payload(['full_name' => 'Maria Atualizada', 'can_pickup_documents' => true]))
            ->assertRedirect();

        $this->assertSame('Maria Atualizada', $contact->refresh()->full_name);
        $this->assertTrue(AuditLog::query()->where('event', 'patient_contacts.updated')->exists());

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.contacts.index', $patient).'?search=Atualizada')
            ->assertOk()
            ->assertViewHas('contacts', fn ($contacts): bool => $contacts->contains(fn ($item): bool => $item->full_name === 'Maria Atualizada'));
    }

    public function test_only_one_primary_contact_per_patient(): void
    {
        $administrator = $this->userWithRole('administrator');
        $patient = $this->patient();
        $first = $this->contact($patient, ['full_name' => 'Contato Principal Antigo', 'is_primary' => true]);
        $second = $this->contact($patient, ['full_name' => 'Contato Principal Novo']);

        $this->actingAs($administrator)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.contacts.set-primary', [$patient, $second]))
            ->assertRedirect();

        $this->assertFalse($first->refresh()->is_primary);
        $this->assertTrue($second->refresh()->is_primary);
        $this->assertTrue(AuditLog::query()->where('event', 'patient_contacts.primary_changed')->exists());
        $this->assertTrue(PatientTimelineEvent::query()->where('patient_id', $patient->id)->where('title', 'Contato principal alterado')->exists());
    }

    public function test_contact_type_sets_responsible_flags(): void
    {
        $administrator = $this->userWithRole('administrator');
        $patient = $this->patient();

        $this->actingAs($administrator)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.contacts.store', $patient), $this->payload([
                'full_name' => 'Responsável Legal',
                'contact_type' => 'legal_responsible',
                'is_legal_responsible' => false,
            ]))
            ->assertRedirect();

        $legal = PatientContact::query()->where('full_name', 'Responsável Legal')->firstOrFail();
        $this->assertTrue($legal->is_legal_responsible);

        $this->actingAs($administrator)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.contacts.store', $patient), $this->payload([
                'full_name' => 'Responsável Financeiro',
                'contact_type' => 'financial_responsible',
                'is_financial_responsible' => false,
            ]))
            ->assertRedirect();

        $financial = PatientContact::query()->where('full_name', 'Responsável Financeiro')->firstOrFail();
        $this->assertTrue($financial->is_financial_responsible);
        $this->assertTrue(AuditLog::query()->where('event', 'patient_contacts.created')->exists());
    }

    public function test_sensitive_notes_rbac_multiunit_and_auditing(): void
    {
        $doctor = $this->userWithRole('doctor');
        $operator = $this->userWithRole('operator');
        $patient = $this->patient();
        $contact = $this->contact($patient, ['sensitive_notes' => 'Apenas equipe autorizada']);

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.contacts.show', [$patient, $contact]))
            ->assertOk()
            ->assertDontSee('Apenas equipe autorizada');

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('clinical.patients.contacts.show', [$patient, $contact]))
            ->assertOk()
            ->assertSee('Apenas equipe autorizada');

        $this->assertTrue(AuditLog::query()->where('event', 'patient_contacts.sensitive_notes_viewed')->exists());

        $otherUnit = DB::table('units')->insertGetId(['name' => 'Outra Unidade Contatos', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($doctor)->withSession(['current_unit_id' => $otherUnit])
            ->get(route('clinical.patients.contacts.index', $patient))
            ->assertForbidden();
    }

    public function test_deactivate_emergency_contact_notifies_and_dashboard_uses_contact_metrics(): void
    {
        $administrator = $this->userWithRole('administrator');
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();
        $contact = $this->contact($patient, ['is_emergency_contact' => true]);

        $this->actingAs($administrator)->withSession(['current_unit_id' => $this->unitId])
            ->patch(route('clinical.patients.contacts.deactivate', [$patient, $contact]))
            ->assertRedirect();

        $this->assertFalse($contact->refresh()->active);
        $this->assertTrue($doctor->notifications()->where('data->title', 'Contato de emergência desativado')->exists());
        $this->assertTrue(AuditLog::query()->where('event', 'patient_contacts.deactivated')->exists());

        $this->actingAs($administrator)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Sem contato de emergência')
            ->assertSee('Contatos autorizados');
    }

    public function test_auditor_cannot_create_contact(): void
    {
        $auditor = $this->userWithRole('auditor');
        $patient = $this->patient();

        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('clinical.patients.contacts.store', $patient), $this->payload())
            ->assertForbidden();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Contato Familiar',
            'preferred_name' => 'Contato',
            'relationship_type' => 'mother',
            'contact_type' => 'family',
            'email' => 'contato@example.test',
            'mobile_phone' => '(11) 99999-0000',
            'state' => 'SP',
            'is_primary' => false,
            'is_emergency_contact' => false,
            'is_legal_responsible' => false,
            'is_financial_responsible' => false,
            'is_caregiver' => false,
            'is_authorized_companion' => false,
            'can_receive_clinical_info' => false,
            'can_receive_financial_info' => false,
            'can_pickup_documents' => false,
            'can_authorize_procedures' => false,
            'contact_allowed' => true,
            'preferred_contact_method' => 'whatsapp',
        ], $overrides);
    }

    private function patient(): Patient
    {
        $registration = app(PatientRegistrationService::class)->generate($this->unitId);

        return Patient::query()->create([
            'unit_id' => $this->unitId,
            'registration_number' => $registration,
            'medical_record_number' => $registration,
            'full_name' => 'Paciente Contatos',
            'name' => 'Paciente Contatos',
            'birth_date' => '1984-05-12',
            'gender' => 'female',
            'status' => 'active',
            'active' => true,
        ]);
    }

    private function contact(Patient $patient, array $overrides = []): PatientContact
    {
        return PatientContact::query()->create(array_merge([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'full_name' => 'Contato Teste',
            'relationship_type' => 'mother',
            'contact_type' => 'family',
            'mobile_phone' => '(11) 98888-0000',
            'active' => true,
            'contact_allowed' => true,
        ], $overrides));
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
