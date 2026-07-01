<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NIC\Models\NicIntervention;
use Database\Seeders\NicSeeder;
use Database\Seeders\SecuritySeeder;

class NicPrescriptionTest extends NursingSAETest
{
    public function test_nic_prescription_creates_link_and_checklist(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NicSeeder::class);
        $unitId = $this->unit('NIC Prescription');
        $nurse = $this->user('nurse');
        $auditor = $this->user('auditor');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);
        $intervention = NicIntervention::query()->where('code', 'NIC-HD-004')->with('activities')->firstOrFail();
        $payload = ['nic_intervention_id' => $intervention->id, 'selected_activities' => $intervention->activities->pluck('id')->all(), 'prescribed_frequency' => 'every_session', 'prescribed_shift' => 'pre_session', 'instructions' => 'Validar com enfermeiro antes da sessão.'];
        $this->actingAs($auditor)->withSession(['current_unit_id' => $unitId])->postJson(route('nursing-sae.prescriptions.nic.store', $record), $payload)->assertForbidden();
        $prescriptionId = $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])->postJson(route('nursing-sae.prescriptions.nic.store', $record), $payload)->assertCreated()->json('id');
        $this->assertDatabaseHas('nursing_prescription_nic_links', ['nursing_prescription_id' => $prescriptionId, 'nic_intervention_id' => $intervention->id, 'prescribed_frequency' => 'every_session']);
        $this->assertDatabaseCount('nursing_intervention_checks', 2);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nic_prescription_created']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nic_checklist_generated']);
    }
}
