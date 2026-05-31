<?php

namespace Tests\Feature\Compliance;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Compliance\Models\AuditLog;
use App\Services\Security\UserAdministrationService;
use Database\Seeders\MasterUserSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnterpriseAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SecuritySeeder::class);
        $this->seed(MasterUserSeeder::class);
    }

    public function test_login_and_logout_generate_audit_logs(): void
    {
        $user = $this->userWithRole('operator', ['password' => Hash::make('Password123!')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.login', 'user_id' => $user->id]);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.logout', 'user_id' => $user->id]);
    }

    public function test_admin_deactivation_generates_audit_log(): void
    {
        $admin = $this->userWithRole('administrator');
        $target = $this->userWithRole('operator');

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->patch(route('administration.users.deactivate', $target))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['event' => 'user.deactivated', 'user_id' => $admin->id]);
    }

    public function test_blocked_master_attempt_generates_audit_log(): void
    {
        $master = User::query()->where('email', config('nephrocore.master.email'))->firstOrFail();

        try {
            app(\App\Services\Security\MasterProtectionService::class)->assertCanDeactivate($master, $master);
        } catch (\Throwable) {
            //
        }

        $this->assertDatabaseHas('audit_logs', ['event' => 'security.master_protection_blocked', 'status' => 'blocked']);
    }

    public function test_access_denied_generates_audit_log(): void
    {
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)
            ->get(route('compliance.audit-logs.index'))
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', ['event' => 'access.module_denied', 'status' => 'blocked']);
    }

    public function test_user_update_registers_old_and_new_values_without_password(): void
    {
        $admin = $this->userWithRole('administrator');
        $target = $this->userWithRole('operator', ['first_name' => 'Old']);

        $service = app(UserAdministrationService::class);
        $request = request();
        $request->setUserResolver(fn () => $admin);

        $target->forceFill(['first_name' => 'New', 'password' => Hash::make('Secret123!')])->save();

        $log = AuditLog::query()->where('event', 'User.updated')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('Old', $log->old_values['first_name'] ?? null);
        $this->assertSame('New', $log->new_values['first_name'] ?? null);
        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
    }

    public function test_auditor_accesses_audit_logs_and_unauthorized_user_does_not(): void
    {
        $auditor = $this->userWithRole('auditor');
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($auditor)->get(route('compliance.audit-logs.index'))->assertOk();
        $this->actingAs($doctor)->get(route('compliance.audit-logs.index'))->assertForbidden();
    }

    public function test_export_requires_permission(): void
    {
        $auditor = $this->userWithRole('auditor');
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)->get(route('compliance.audit-logs.export'))->assertForbidden();
        $this->actingAs($auditor)->get(route('compliance.audit-logs.export'))->assertOk();
    }

    public function test_audit_permissions_are_seeded(): void
    {
        foreach (['audit.view', 'audit.export', 'audit.manage', 'compliance.audit.view', 'compliance.audit.export', 'compliance.dashboard.view'] as $permission) {
            $this->assertDatabaseHas('permissions', ['name' => $permission]);
        }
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
