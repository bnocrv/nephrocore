<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use Database\Seeders\NandaSeeder;
use Database\Seeders\SecuritySeeder;

class NandaLinkTest extends NursingSAETest
{
    public function test_nanda_link_create_remove_invalid_indicator_rbac_and_multiunit(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NandaSeeder::class);
        $unitId = $this->unit('NANDA Link');
        $otherUnit = $this->unit('NANDA Other');
        $nurse = $this->user('nurse');
        $auditor = $this->user('auditor');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);
        $manual = $record->diagnoses()->create(['title' => 'Diagnóstico manual', 'priority' => 'medium', 'status' => 'active']);
        $nanda = NandaDiagnosis::query()->where('code', 'NHD-001')->with('indicators')->firstOrFail();
        $other = NandaDiagnosis::query()->where('code', 'NHD-002')->with('indicators')->firstOrFail();

        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])
            ->postJson(route('nursing-sae.diagnoses.nanda-link', $manual), ['nanda_diagnosis_id' => $nanda->id, 'selected_indicators' => [$other->indicators->first()->id]])
            ->assertJsonValidationErrors(['selected_indicators']);

        $this->postJson(route('nursing-sae.diagnoses.nanda-link', $manual), ['nanda_diagnosis_id' => $nanda->id, 'selected_indicators' => [$nanda->indicators->first()->id], 'confidence_score' => 70])
            ->assertOk()
            ->assertJsonPath('nanda_code', 'NHD-001');

        $this->actingAs($auditor)->withSession(['current_unit_id' => $unitId])->deleteJson(route('nursing-sae.diagnoses.nanda-unlink', $manual))->assertForbidden();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $otherUnit])->deleteJson(route('nursing-sae.diagnoses.nanda-unlink', $manual))->assertForbidden();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])->deleteJson(route('nursing-sae.diagnoses.nanda-unlink', $manual))->assertOk()->assertJsonPath('nanda_code', null);

        $this->postJson(route('nursing-sae.diagnoses.nanda.store', $record), ['nanda_diagnosis_id' => $nanda->id, 'selected_indicators' => [$nanda->indicators->first()->id], 'confidence_score' => 80, 'priority' => 'high'])->assertCreated();
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nanda_linked']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nanda_unlinked']);
    }
}
