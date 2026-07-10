<?php

namespace Tests\Feature\Rbac;

use App\Models\Security\Role;
use App\Models\User;
use App\Shared\Support\RbacMatrix;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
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
            ->assertSee('Clínico')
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

    public function test_route_permission_middlewares_exist_in_rbac_matrix(): void
    {
        $registeredPermissions = collect(RbacMatrix::permissions())->pluck('name');

        $missing = $this->routeMiddlewaresStartingWith('permission:')
            ->map(fn (string $middleware): string => str($middleware)->after('permission:')->before(',')->toString())
            ->unique()
            ->reject(fn (string $permission): bool => $registeredPermissions->contains($permission))
            ->values();

        $this->assertSame([], $missing->all());
    }

    public function test_route_role_middlewares_exist_in_rbac_matrix(): void
    {
        $registeredRoles = collect(array_keys(RbacMatrix::roleDefinitions()));

        $missing = $this->routeMiddlewaresStartingWith('role:')
            ->flatMap(fn (string $middleware): array => explode(',', str($middleware)->after('role:')->before(',guard')->toString()))
            ->map(fn (string $role): string => trim($role))
            ->filter()
            ->unique()
            ->reject(fn (string $role): bool => $registeredRoles->contains($role))
            ->values();

        $this->assertSame([], $missing->all());
    }

    public function test_financial_sus_and_insurance_routes_have_module_and_permission_guards(): void
    {
        $unguarded = collect(Route::getRoutes())
            ->filter(function ($route): bool {
                $name = (string) $route->getName();

                return str_starts_with($name, 'financial.')
                    || str_starts_with($name, 'sus.')
                    || str_starts_with($name, 'insurance-billing.');
            })
            ->reject(function ($route): bool {
                $middleware = collect($route->gatherMiddleware());

                return $middleware->contains(fn (string $entry): bool => str_starts_with($entry, 'module.access:'))
                    && $middleware->contains(fn (string $entry): bool => str_starts_with($entry, 'permission:'));
            })
            ->map(fn ($route): string => (string) $route->getName())
            ->values();

        $this->assertSame([], $unguarded->all());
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

    private function routeMiddlewaresStartingWith(string $prefix)
    {
        return collect(Route::getRoutes())
            ->flatMap(fn ($route): array => $route->gatherMiddleware())
            ->filter(fn (string $middleware): bool => str_starts_with($middleware, $prefix))
            ->values();
    }
}
