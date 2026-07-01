<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Database\Seeders\NicSeeder;
use Database\Seeders\SecuritySeeder;

class NicCatalogTest extends NursingSAETest
{
    public function test_catalog_search_detail_and_activities_are_available(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NicSeeder::class);
        $unitId = $this->unit('NIC Catalog');
        $nurse = $this->user('nurse');
        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])
            ->getJson(route('nursing-sae.nic.data', ['q' => 'infecção']))
            ->assertOk()->assertJsonPath('interventions.data.0.code', 'NIC-HD-001');
        $intervention = NicIntervention::query()->where('code', 'NIC-HD-003')->firstOrFail();
        $this->getJson(route('nursing-sae.nic.show', $intervention))->assertOk()->assertJsonPath('code', 'NIC-HD-003')->assertJsonCount(2, 'activities');
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nic_intervention_viewed']);
    }
}
