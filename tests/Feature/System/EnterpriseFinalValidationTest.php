<?php

namespace Tests\Feature\System;

use App\Models\Security\Role;
use App\Models\User;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EnterpriseFinalValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
    }

    public function test_public_probe_is_minimal_and_security_headers_are_present(): void
    {
        $this->get('/health')
            ->assertOk()
            ->assertJsonStructure(['application', 'status', 'timestamp'])
            ->assertJsonMissing(['environment' => app()->environment()])
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_observability_is_protected_audited_and_exposes_operational_metrics(): void
    {
        $admin = $this->user('administrator');

        $this->get('/system/health')->assertRedirect('/login');
        $this->actingAs($admin)->get('/system/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['checks' => ['database', 'cache', 'private_storage', 'queue']]);
        $this->actingAs($admin)->get('/system/metrics')
            ->assertOk()
            ->assertJsonStructure(['users', 'sessions', 'queue', 'runtime', 'storage']);

        $this->assertDatabaseHas('audit_logs', ['event' => 'system.health_viewed']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'system.metrics_viewed']);
        $this->actingAs($this->user('operator'))->get('/system/metrics')->assertForbidden();
    }

    public function test_core_modules_command_and_rbac_are_ready_for_enterprise_validation(): void
    {
        foreach ([
            'users', 'audit_logs', 'units', 'patients', 'hemodialysis_sessions',
            'inventory_items', 'pharmacy_dispensations', 'financial_transactions',
            'sus_billings', 'insurance_billing_batches', 'financial_report_runs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabela ausente: {$table}");
        }

        $this->artisan('nephrocore:system-check')->assertSuccessful();
        $this->assertTrue($this->user('administrator')->hasPermission('system.metrics.view'));
        $this->assertFalse($this->user('operator')->hasPermission('system.metrics.view'));
    }

    private function user(string $roleName): User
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
