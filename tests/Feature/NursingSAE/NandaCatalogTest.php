<?php

namespace Tests\Feature\NursingSAE;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use Database\Seeders\NandaSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NandaCatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_catalog_search_and_detail_are_available(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NandaSeeder::class);
        $nurse = $this->user('nurse');
        $diagnosis = NandaDiagnosis::query()->where('code', 'NHD-001')->firstOrFail();

        $this->actingAs($nurse)->get(route('nursing-sae.nanda.index', ['q' => 'infecção']))->assertOk()->assertSee('Risco de infecção');
        $this->getJson(route('nursing-sae.nanda.data', ['q' => 'NHD-001']))->assertOk()->assertJsonPath('diagnoses.data.0.code', 'NHD-001');
        $this->getJson(route('nursing-sae.nanda.show', $diagnosis))->assertOk()->assertJsonPath('code', 'NHD-001')->assertJsonPath('indicators.0.indicator_type', 'risk_factor');
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nanda_catalog_viewed']);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $r = Role::query()->where('name', $role)->firstOrFail();
        $user->syncRoles([$r->name]);
        $user->legacyRoles()->syncWithoutDetaching([$r->id]);

        return $user->refresh();
    }
}
