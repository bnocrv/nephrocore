<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use Database\Seeders\SecuritySeeder;

class NursingSAEWorkflowTest extends NursingSAETest
{
    public function test_close_is_blocked_until_required_workflow_is_complete(): void
    {
        $this->seed(SecuritySeeder::class);
        $unitId = $this->unit('SAE Workflow');
        $nurse = $this->user('nurse');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])->postJson(route('nursing-sae.close', $record))->assertJsonValidationErrors(['history', 'diagnoses', 'care_plans', 'final_evolution']);

        $record->history()->create(['main_complaint' => 'Rotina HD', 'clinical_history' => 'Histórico coletado', 'collected_by' => $nurse->id, 'collected_at' => now()]);
        $diagnosis = $record->diagnoses()->create(['title' => 'risco de infecção', 'priority' => 'medium', 'status' => 'active']);
        $record->carePlans()->create(['diagnosis_id' => $diagnosis->id, 'goal' => 'Prevenir infecção', 'expected_outcome' => 'Acesso sem sinais flogísticos', 'priority' => 'medium', 'status' => 'active']);
        $record->evolutions()->create(['evolution_type' => 'discharge', 'assessment' => 'Paciente liberado com orientações.', 'recorded_by' => $nurse->id, 'recorded_at' => now()]);

        $this->postJson(route('nursing-sae.close', $record))->assertOk();
        $this->assertDatabaseHas('nursing_sae_records', ['id' => $record->id, 'status' => 'closed']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.closed']);
    }

    public function test_check_requires_justification_when_not_done(): void
    {
        $this->seed(SecuritySeeder::class);
        $unitId = $this->unit('SAE Check');
        $nurse = $this->user('nurse');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);
        $prescription = $record->prescriptions()->create(['intervention' => 'inspecionar pele', 'frequency' => '1x sessão', 'starts_at' => now(), 'status' => 'active', 'prescribed_by' => $nurse->id]);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])->postJson(route('nursing-sae.prescriptions.check', $prescription), ['status' => 'not_done'])->assertJsonValidationErrors(['notes']);
        $this->postJson(route('nursing-sae.prescriptions.check', $prescription), ['status' => 'not_done', 'notes' => 'Paciente recusou.'])->assertCreated();
    }
}
