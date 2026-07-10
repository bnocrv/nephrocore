<?php

namespace Tests\Feature\Administration;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Administration\Models\Clinic;
use App\Modules\Administration\Models\Organization;
use App\Modules\Administration\Models\SystemSetting;
use App\Modules\Administration\Models\Unit;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdministrationStructureTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SystemSettingsSeeder::class);
    }

    public function test_administrator_can_create_organization_clinic_and_unit(): void
    {
        $admin = $this->userWithRole('administrator');

        $this->actingAs($admin)
            ->post(route('administration.organizations.store'), [
                'legal_name' => 'Nephro Holding Ltda',
                'trade_name' => 'Nephro Holding',
                'document' => '12345678000190',
                'document_type' => 'cnpj',
                'email' => 'admin@nephro.test',
                'phone' => '+55 11 4000-0000',
                'active' => '1',
            ])
            ->assertRedirect(route('administration.organizations.index'));

        $organization = Organization::query()->where('document', '12345678000190')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('administration.clinics.store'), [
                'organization_id' => $organization->id,
                'legal_name' => 'Clinica Renal Paulista Ltda',
                'trade_name' => 'Clinica Renal Paulista',
                'document' => '22345678000190',
                'cnes' => '1234567',
                'active' => '1',
            ])
            ->assertRedirect(route('administration.clinics.index'));

        $clinic = Clinic::query()->where('document', '22345678000190')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('administration.units.store'), [
                'organization_id' => $organization->id,
                'clinic_id' => $clinic->id,
                'name' => 'Unidade HD Paulista',
                'code' => 'HD-SP-01',
                'document' => '32345678000190',
                'type' => 'dialysis_center',
                'timezone' => 'America/Sao_Paulo',
                'address_city' => 'Sao Paulo',
                'address_state' => 'SP',
                'address_country' => 'BR',
                'active' => '1',
                'is_main' => '1',
            ])
            ->assertRedirect(route('administration.units.index'));

        $this->assertDatabaseHas('units', [
            'clinic_id' => $clinic->id,
            'code' => 'HD-SP-01',
            'is_main' => true,
            'active' => true,
        ]);
    }

    public function test_unit_user_assignment_requires_confirmation_and_persists_link(): void
    {
        $admin = $this->userWithRole('administrator');
        $operator = $this->userWithRole('operator');
        $unit = $this->unit();

        $this->actingAs($admin)
            ->post(route('administration.units.users.store', $unit), [
                'user_id' => $operator->id,
                'role_context' => 'operacao',
                'is_default' => '1',
            ])
            ->assertRedirect(route('password.confirm'));

        $this->assertDatabaseMissing('unit_user', ['unit_id' => $unit->id, 'user_id' => $operator->id]);

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->post(route('administration.units.users.store', $unit), [
                'user_id' => $operator->id,
                'role_context' => 'operacao',
                'is_default' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('unit_user', [
            'unit_id' => $unit->id,
            'user_id' => $operator->id,
            'role_context' => 'operacao',
            'is_default' => true,
            'active' => true,
        ]);
    }

    public function test_settings_page_updates_editable_system_settings(): void
    {
        $admin = $this->userWithRole('administrator');

        $this->actingAs($admin)
            ->get(route('administration.settings.index', ['group' => 'system']))
            ->assertOk()
            ->assertSee('Sistema')
            ->assertSee('E-mail de suporte');

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->put(route('administration.settings.update', ['group' => 'system']), [
                'settings' => [
                    'support_email' => 'suporte-final@nephrocore.test',
                    'support_phone' => '+55 11 9999-0000',
                ],
            ])
            ->assertRedirect(route('administration.settings.index', ['group' => 'system']));

        $this->assertSame(
            'suporte-final@nephrocore.test',
            SystemSetting::query()->where('group', 'system')->where('key', 'support_email')->firstOrFail()->effectiveValue()
        );
    }

    public function test_non_administrative_user_cannot_manage_enterprise_structure(): void
    {
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)->get(route('administration.organizations.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('administration.clinics.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('administration.units.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('administration.settings.index'))->assertForbidden();
    }

    private function unit(): Unit
    {
        $organization = Organization::query()->create([
            'uuid' => (string) str()->uuid(),
            'legal_name' => 'Organizacao Teste Ltda',
            'trade_name' => 'Organizacao Teste',
            'document' => '42345678000190',
            'document_type' => 'cnpj',
            'active' => true,
        ]);

        $clinic = Clinic::query()->create([
            'uuid' => (string) str()->uuid(),
            'organization_id' => $organization->id,
            'legal_name' => 'Clinica Teste Ltda',
            'trade_name' => 'Clinica Teste',
            'document' => '52345678000190',
            'active' => true,
        ]);

        return Unit::query()->create([
            'uuid' => (string) str()->uuid(),
            'organization_id' => $organization->id,
            'clinic_id' => $clinic->id,
            'name' => 'Unidade Teste',
            'code' => 'UT-01',
            'document' => '62345678000190',
            'type' => 'dialysis_center',
            'timezone' => 'America/Sao_Paulo',
            'address_country' => 'BR',
            'active' => true,
            'is_main' => true,
        ]);
    }

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'role' => $roleName,
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ], $attributes));

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }
}
