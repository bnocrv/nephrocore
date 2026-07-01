<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use Database\Seeders\SecuritySeeder;

class NursingSAERBACTest extends NursingSAETest
{
    public function test_rbac_and_multiunit_are_respected(): void
    {
        $this->seed(SecuritySeeder::class);
        $unitId = $this->unit('SAE RBAC');
        $otherUnit = $this->unit('SAE Outra');
        $nurse = $this->user('nurse');
        $doctor = $this->user('doctor');
        $auditor = $this->user('auditor');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);

        $this->actingAs($doctor)->withSession(['current_unit_id' => $unitId])->get(route('nursing-sae.show', $record))->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $unitId])->putJson(route('nursing-sae.history.update', $record), ['main_complaint' => 'x', 'clinical_history' => 'y'])->assertForbidden();
        $this->actingAs($nurse)->withSession(['current_unit_id' => $otherUnit])->get(route('nursing-sae.show', $record))->assertForbidden();

        $this->assertTrue($nurse->hasPermission('nursing_sae.close'));
        $this->assertFalse($auditor->hasPermission('nursing_sae.update'));
        $this->assertTrue($auditor->hasPermission('nursing_sae.audit'));
    }
}
