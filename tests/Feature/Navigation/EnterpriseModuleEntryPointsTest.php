<?php

namespace Tests\Feature\Navigation;

use App\Models\Security\Role;
use App\Models\User;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnterpriseModuleEntryPointsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
    }

    public function test_enterprise_navigation_points_to_real_module_entry_pages(): void
    {
        $admin = $this->administrator();
        $unitId = DB::table('units')->insertGetId($this->unitData('Unidade Navegação'));

        $response = $this->actingAs($admin)
            ->withSession(['current_unit_id' => $unitId])
            ->get(route('home'))
            ->assertOk();

        $response
            ->assertSee(route('scheduling.index'), false)
            ->assertSee(route('operations.realtime-panel.index'), false)
            ->assertSee(route('analytics.index'), false)
            ->assertSee(route('compliance.index'), false);

        $this->actingAs($admin)->withSession(['current_unit_id' => $unitId])->get(route('scheduling.index'))
            ->assertOk()
            ->assertSee('Agenda inteligente')
            ->assertSee('Agenda HD dos próximos 7 dias');

        $this->actingAs($admin)->withSession(['current_unit_id' => $unitId])->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Visão assistencial e operacional')
            ->assertSee('Sessões HD por status')
            ->assertSee('Fluxo financeiro semestral');

        $this->actingAs($admin)->withSession(['current_unit_id' => $unitId])->get(route('compliance.index'))
            ->assertOk()
            ->assertSee('Eventos Recentes');
    }

    public function test_realtime_panel_resolves_legacy_unit_active_column_when_session_has_no_unit(): void
    {
        $admin = $this->administrator();
        $unitId = DB::table('units')->insertGetId($this->unitData('Unidade Fallback'));

        DB::table('unit_user')->insert([
            'user_id' => $admin->id,
            'unit_id' => $unitId,
            'is_default' => true,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame($unitId, $admin->fresh()->defaultUnit()?->id);

        $this->actingAs($admin)->get(route('operations.realtime-panel.index'))
            ->assertOk()
            ->assertSee('Unidade Fallback');
    }

    private function administrator(): User
    {
        $user = User::factory()->create([
            'role' => 'administrator',
            'active' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);

        return $user->refresh();
    }

    private function unitData(string $name): array
    {
        return [
            'name' => $name,
            'legal_name' => $name.' Ltda.',
            'tax_id' => uniqid('unit-', true),
            'email' => strtolower(str_replace(' ', '-', $name)).'@example.test',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
