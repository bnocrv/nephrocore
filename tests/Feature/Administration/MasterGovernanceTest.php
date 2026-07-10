<?php

namespace Tests\Feature\Administration;

use App\Models\Security\Permission;
use App\Models\Security\Role;
use App\Models\User;
use App\Services\Security\MasterProtectionService;
use Database\Seeders\MasterUserSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MasterGovernanceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SecuritySeeder::class);
        $this->seed(MasterUserSeeder::class);
    }

    public function test_master_user_exists_and_has_all_permissions(): void
    {
        $master = User::query()->where('email', config('nephrocore.master.email'))->first();

        $this->assertNotNull($master);
        $this->assertTrue($master->active_for_auth);
        $this->assertTrue($master->hasRole('master'));
        $this->assertNotNull($master->password_changed_at);
        $this->assertSame('America/Sao_Paulo', $master->timezone);
        $this->assertSame('pt_BR', $master->locale);

        $permissionCount = Permission::query()->count();

        $this->assertCount($permissionCount, $master->getAllPermissions());
    }

    public function test_last_active_master_cannot_be_deactivated_by_protection_service(): void
    {
        $master = User::query()->where('email', config('nephrocore.master.email'))->firstOrFail();

        $this->expectException(ValidationException::class);
        app(MasterProtectionService::class)->assertCanDeactivate($master, $master);
    }

    public function test_non_master_cannot_edit_master(): void
    {
        $admin = $this->userWithRole('administrator');
        $master = User::query()->where('email', config('nephrocore.master.email'))->firstOrFail();

        $this->actingAs($admin)
            ->get(route('administration.users.edit', $master))
            ->assertForbidden();
    }

    public function test_admin_can_deactivate_common_user(): void
    {
        $admin = $this->userWithRole('administrator');
        $operator = $this->userWithRole('operator');

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('administration.users.deactivate', $operator))
            ->assertRedirect();

        $this->assertFalse($operator->fresh()->active_for_auth);
    }

    public function test_sensitive_user_deactivation_requires_recent_password_confirmation(): void
    {
        $admin = $this->userWithRole('administrator');
        $operator = $this->userWithRole('operator');

        $this->actingAs($admin)
            ->patch(route('administration.users.deactivate', $operator))
            ->assertRedirect(route('password.confirm'));

        $this->assertTrue($operator->fresh()->active_for_auth);
    }

    public function test_force_logout_removes_user_sessions(): void
    {
        $admin = $this->userWithRole('administrator');
        $operator = $this->userWithRole('operator');

        DB::table('sessions')->insert([
            'id' => 'forced-session-id',
            'user_id' => $operator->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->post(route('administration.users.force-logout', $operator))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'forced-session-id']);
    }

    public function test_security_and_sessions_pages_require_permission(): void
    {
        $auditor = $this->userWithRole('auditor');
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($auditor)->get(route('administration.security.index'))->assertOk();
        $this->actingAs($auditor)->get(route('administration.sessions.index'))->assertOk();

        $this->actingAs($doctor)->get(route('administration.security.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('administration.sessions.index'))->assertForbidden();
    }

    public function test_new_administrative_permissions_are_seeded(): void
    {
        $permissions = Permission::query()->whereIn('name', [
            'security.view',
            'security.manage',
            'sessions.view',
            'sessions.manage',
            'users.activate',
            'users.deactivate',
            'users.force_logout',
            'users.reset_password',
            'master.protect',
        ])->pluck('name')->all();

        $this->assertEqualsCanonicalizing([
            'security.view',
            'security.manage',
            'sessions.view',
            'sessions.manage',
            'users.activate',
            'users.deactivate',
            'users.force_logout',
            'users.reset_password',
            'master.protect',
        ], $permissions);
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
