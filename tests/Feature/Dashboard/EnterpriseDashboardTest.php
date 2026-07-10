<?php

namespace Tests\Feature\Dashboard;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EnterpriseDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SecuritySeeder::class);
    }

    public function test_guest_does_not_access_dashboard(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_inactive_user_does_not_access_dashboard(): void
    {
        $user = $this->userWithRole('operator', ['active' => false, 'is_active' => false]);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('login'));
    }

    public function test_master_sees_complete_dashboard(): void
    {
        $master = $this->userWithRole('master');

        $this->actingAs($master)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Painel executivo')
            ->assertSee('Modo operação diária')
            ->assertSee('Hoje, agora e o que precisa de ação')
            ->assertSee('Segurança')
            ->assertSee('Matriz RBAC')
            ->assertSee('Mapa de Módulos');
    }

    public function test_doctor_sees_clinical_content(): void
    {
        $doctor = $this->userWithRole('doctor');

        $this->actingAs($doctor)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Snapshot Clínico')
            ->assertSee('Clínico')
            ->assertDontSee('Faturamento Mensal');
    }

    public function test_billing_sees_financial_content(): void
    {
        $billing = $this->userWithRole('billing');

        $this->actingAs($billing)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Faturamento')
            ->assertSee('Faturamento Mensal')
            ->assertDontSee('Alertas clínicos');
    }

    public function test_auditor_sees_compliance_content(): void
    {
        $auditor = $this->userWithRole('auditor');

        $this->actingAs($auditor)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Compliance')
            ->assertSee('Ver segurança')
            ->assertSee('Permissões carregadas');
    }

    public function test_quick_actions_respect_permissions(): void
    {
        $service = app(DashboardOverviewService::class);
        $doctor = $this->userWithRole('doctor');
        $master = $this->userWithRole('master');

        $doctorActions = $service->getQuickActionsForUser($doctor)->pluck('label')->all();
        $masterActions = $service->getQuickActionsForUser($master)->pluck('label')->all();

        $this->assertNotContains('Gerenciar usuários', $doctorActions);
        $this->assertContains('Gerenciar usuários', $masterActions);
        $this->assertContains('Matriz RBAC', $masterActions);
    }

    public function test_dashboard_service_returns_expected_structure(): void
    {
        $service = app(DashboardOverviewService::class);
        $master = $this->userWithRole('master');

        $overview = $service->overviewFor($master);

        $this->assertArrayHasKey('executiveMetrics', $overview);
        $this->assertArrayHasKey('operationalStatus', $overview);
        $this->assertArrayHasKey('clinicalSnapshot', $overview);
        $this->assertArrayHasKey('alerts', $overview);
        $this->assertGreaterThan(0, $overview['executiveMetrics']->count());
        $this->assertGreaterThan(0, $overview['moduleCards']->count());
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
