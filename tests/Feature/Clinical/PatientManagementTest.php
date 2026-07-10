<?php

namespace Tests\Feature\Clinical;

use App\Models\Audit\AuditLog;
use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientRegistrationService;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PatientManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected int $unitA;

    protected int $unitB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->unitA = DB::table('units')->insertGetId(['name' => 'Unidade Centro', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->unitB = DB::table('units')->insertGetId(['name' => 'Unidade Norte', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_patient_can_be_created_with_automatic_registration(): void
    {
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA])
            ->post(route('clinical.patients.store'), $this->payload())
            ->assertRedirect();

        $patient = Patient::query()->where('cpf', '52998224725')->first();

        $this->assertNotNull($patient);
        $this->assertMatchesRegularExpression('/^NCR-\d{4}-\d{6}$/', $patient->registration_number);
        $this->assertSame($this->unitA, (int) $patient->unit_id);
    }

    public function test_patient_creation_ignores_spoofed_unit_for_non_master(): void
    {
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA])
            ->post(route('clinical.patients.store'), $this->payload([
                'cpf' => '16899535009',
                'unit_id' => $this->unitB,
            ]))
            ->assertRedirect();

        $patient = Patient::query()->where('cpf', '16899535009')->firstOrFail();

        $this->assertSame($this->unitA, (int) $patient->unit_id);
    }

    public function test_patient_can_be_viewed_and_updated(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient(['unit_id' => $this->unitA]);

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA])
            ->get(route('clinical.patients.show', $patient))
            ->assertOk()
            ->assertSee($patient->registration_number);

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA])
            ->put(route('clinical.patients.update', $patient), $this->payload(['full_name' => 'Maria Silva Atualizada', 'cpf' => '16899535009']))
            ->assertRedirect();

        $this->assertSame('Maria Silva Atualizada', $patient->refresh()->full_name);
    }

    public function test_search_and_filters_work(): void
    {
        $doctor = $this->userWithRole('doctor');
        $this->patient(['full_name' => 'Ana Busca Inteligente', 'cpf' => '52998224725', 'unit_id' => $this->unitA]);
        $this->patient(['full_name' => 'Carlos Outro', 'cpf' => '16899535009', 'unit_id' => $this->unitB, 'status' => 'inactive']);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitA])
            ->get(route('clinical.patients.index', ['search' => 'Ana Busca']))
            ->assertOk()
            ->assertSee('Ana Busca Inteligente')
            ->assertDontSee('Carlos Outro');
    }

    public function test_patient_show_is_blocked_when_current_unit_differs(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient(['unit_id' => $this->unitA]);

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitB])
            ->get(route('clinical.patients.show', $patient))
            ->assertForbidden();
    }

    public function test_rbac_blocks_user_without_permission(): void
    {
        $inventory = $this->userWithRole('inventory_manager');

        $this->actingAs($inventory)
            ->get(route('clinical.patients.index'))
            ->assertForbidden();
    }

    public function test_master_can_transfer_and_mark_deceased(): void
    {
        $master = $this->userWithRole('master');
        $patient = $this->patient(['unit_id' => $this->unitA]);

        $this->actingAs($master)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.transfer', $patient), ['unit_id' => $this->unitB])
            ->assertRedirect();

        $this->assertSame($this->unitB, (int) $patient->refresh()->unit_id);
        $this->assertSame('transferred', $patient->status);

        $this->actingAs($master)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.mark-deceased', $patient))
            ->assertRedirect();

        $this->assertSame('deceased', $patient->refresh()->status);
        $this->assertFalse($patient->active);
        $this->assertFalse($patient->is_active);
        $this->assertNotNull($patient->deceased_at);
    }

    public function test_sensitive_patient_status_actions_require_password_confirmation(): void
    {
        $master = $this->userWithRole('master');
        $patient = $this->patient(['unit_id' => $this->unitA]);

        $this->actingAs($master)
            ->patch(route('clinical.patients.deactivate', $patient))
            ->assertRedirect(route('password.confirm'));

        $this->assertSame('active', $patient->refresh()->status);
        $this->assertTrue($patient->active);
    }

    public function test_transfer_rejects_same_inactive_and_unlinked_destination_units(): void
    {
        $master = $this->userWithRole('master');
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient(['unit_id' => $this->unitA]);
        $inactiveUnit = DB::table('units')->insertGetId(['name' => 'Unidade Inativa', 'active' => false, 'is_active' => false, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($master)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.transfer', $patient), ['unit_id' => $this->unitA])
            ->assertStatus(422);

        $this->actingAs($master)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.transfer', $patient), ['unit_id' => $inactiveUnit])
            ->assertNotFound();

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA, 'auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.transfer', $patient), ['unit_id' => $this->unitB])
            ->assertForbidden();

        $this->assertSame($this->unitA, (int) $patient->refresh()->unit_id);
    }

    public function test_deceased_patient_cannot_be_activated_or_transferred_again(): void
    {
        $master = $this->userWithRole('master');
        $patient = $this->patient(['unit_id' => $this->unitA]);

        $this->actingAs($master)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.mark-deceased', $patient))
            ->assertRedirect();

        $this->actingAs($master)
            ->patch(route('clinical.patients.activate', $patient))
            ->assertSessionHasErrors('patient');

        $this->actingAs($master)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('clinical.patients.transfer', $patient), ['unit_id' => $this->unitB])
            ->assertSessionHasErrors('patient');

        $this->assertSame('deceased', $patient->refresh()->status);
        $this->assertSame($this->unitA, (int) $patient->unit_id);
    }

    public function test_audit_and_dashboard_are_updated(): void
    {
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA])
            ->post(route('clinical.patients.store'), $this->payload(['cpf' => '16899535009']))
            ->assertRedirect();

        $this->assertTrue(AuditLog::query()->where('event', 'patients.created')->exists());

        $this->actingAs($doctor)
            ->withSession(['current_unit_id' => $this->unitA])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Pacientes ativos')
            ->assertSee('Novos pacientes');
    }

    public function test_registration_service_generates_unique_numbers(): void
    {
        $first = app(PatientRegistrationService::class)->generate($this->unitA);
        $this->patient(['registration_number' => $first, 'medical_record_number' => $first, 'unit_id' => $this->unitA]);
        $second = app(PatientRegistrationService::class)->generate($this->unitA);

        $this->assertNotSame($first, $second);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Maria Silva',
            'birth_date' => '1980-05-10',
            'gender' => 'female',
            'cpf' => '52998224725',
            'email' => 'maria@example.com',
            'mobile_phone' => '(11) 99999-0000',
            'status' => 'active',
            'active' => true,
            'lgpd_consent' => true,
            'blood_type' => 'O',
            'rh_factor' => 'positive',
            'weight' => 68.5,
            'height' => 1.65,
        ], $overrides);
    }

    private function patient(array $attributes = []): Patient
    {
        $registration = $attributes['registration_number'] ?? app(PatientRegistrationService::class)->generate($attributes['unit_id'] ?? $this->unitA);

        return Patient::query()->create(array_merge($this->payload([
            'registration_number' => $registration,
            'medical_record_number' => $registration,
            'cpf' => null,
            'unit_id' => $this->unitA,
            'created_by' => null,
            'updated_by' => null,
        ]), $attributes));
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create([
            'role' => $roleName,
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }
}
