<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Database\Seeders\NicSeeder;
use Database\Seeders\SecuritySeeder;

class NicLinkTest extends NursingSAETest
{
    public function test_nic_link_remove_invalid_activity_rbac_and_multiunit(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NicSeeder::class);
        $unitId = $this->unit('NIC Link');
        $otherUnit = $this->unit('NIC Other');
        $nurse = $this->user('nurse');
        $auditor = $this->user('auditor');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);
        $prescription = $record->prescriptions()->create(['intervention' => 'Prescrição manual', 'frequency' => 'diária', 'starts_at' => now(), 'status' => 'active', 'prescribed_by' => $nurse->id]);
        $nic = NicIntervention::query()->where('code', 'NIC-HD-003')->with('activities')->firstOrFail();
        $other = NicIntervention::query()->where('code', 'NIC-HD-005')->with('activities')->firstOrFail();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])->postJson(route('nursing-sae.prescriptions.nic-link', $prescription), ['nic_intervention_id' => $nic->id, 'selected_activities' => [$other->activities->first()->id]])->assertJsonValidationErrors(['selected_activities']);
        $this->postJson(route('nursing-sae.prescriptions.nic-link', $prescription), ['nic_intervention_id' => $nic->id, 'selected_activities' => [$nic->activities->first()->id], 'prescribed_frequency' => 'every_session', 'prescribed_shift' => 'pre_session'])->assertOk()->assertJsonPath('nic_intervention_id', $nic->id);
        $this->actingAs($auditor)->withSession(['current_unit_id' => $unitId])->deleteJson(route('nursing-sae.prescriptions.nic-unlink', $prescription))->assertForbidden();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $otherUnit])->deleteJson(route('nursing-sae.prescriptions.nic-unlink', $prescription))->assertForbidden();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])->deleteJson(route('nursing-sae.prescriptions.nic-unlink', $prescription))->assertOk()->assertJsonPath('removed', true);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nic_link_created']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nic_link_removed']);
    }
}
