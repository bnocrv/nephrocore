<?php

namespace Tests\Feature\Rbac;

use App\Models\Security\Role;
use App\Models\User;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EnterpriseRbacTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionsSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_master_can_access_user_management(): void
    {
        $master = $this->userWithRole('master');

        $this->actingAs($master)
            ->get(route('administration.users.index'))
            ->assertOk()
            ->assertSee('Gestao de Usuarios');
    }

    public function test_billing_user_cannot_access_user_management(): void
    {
        $billing = $this->userWithRole('billing');

        $this->actingAs($billing)
            ->get(route('administration.users.index'))
            ->assertForbidden();
    }

    public function test_master_can_view_permission_matrix(): void
    {
        $master = $this->userWithRole('master');

        $this->actingAs($master)
            ->get(route('administration.permissions.index'))
            ->assertOk()
            ->assertSee('Matriz de Permissoes')
            ->assertSee('clinical.manage');
    }

    public function test_sidebar_responds_to_permissions(): void
    {
        $doctor = $this->userWithRole('doctor');
        $billing = $this->userWithRole('billing');

        $this->actingAs($doctor)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Clinical')
            ->assertDontSee('Faturamento');

        $this->actingAs($billing)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Faturamento')
            ->assertDontSee('Compliance');
    }

    public function test_role_assignment_grants_expected_permissions(): void
    {
        $auditor = $this->userWithRole('auditor');

        $this->assertTrue($auditor->hasPermission('compliance.view'));
        $this->assertTrue($auditor->hasPermission('analytics.view'));
        $this->assertFalse($auditor->hasPermission('billing.manage'));
    }

    public function test_inactive_user_is_forced_out_of_panel(): void
    {
        $inactive = $this->userWithRole('administrator', [
            'active' => false,
            'is_active' => false,
        ]);

        $this->actingAs($inactive)
            ->get(route('home'))
            ->assertRedirect(route('login'));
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
