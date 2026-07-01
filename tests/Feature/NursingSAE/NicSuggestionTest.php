<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\NursingSAE\NANDA\Models\NandaDiagnosis;
use Database\Seeders\NicSeeder;
use Database\Seeders\SecuritySeeder;

class NicSuggestionTest extends NursingSAETest
{
    public function test_suggestion_uses_confirmed_nanda_with_transparent_score(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NicSeeder::class);
        $unitId = $this->unit('NIC Suggest');
        $nurse = $this->user('nurse');
        $doctor = $this->user('doctor');
        $patient = $this->patient($unitId);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);
        $nanda = NandaDiagnosis::query()->where('code', 'NHD-001')->firstOrFail();
        $record->diagnoses()->create(['nanda_diagnosis_id' => $nanda->id, 'diagnosis_code' => $nanda->code, 'nanda_code' => $nanda->code, 'nanda_title' => $nanda->title, 'diagnostic_type' => $nanda->diagnostic_type, 'title' => $nanda->title, 'priority' => 'high', 'status' => 'active']);
        $record->riskAssessments()->create(['risk_type' => 'infection', 'score' => 9, 'classification' => 'critical', 'details_json' => [], 'assessed_by' => $nurse->id, 'assessed_at' => now()]);
        $this->actingAs($doctor)->withSession(['current_unit_id' => $unitId])
            ->getJson(route('nursing-sae.nic.suggestions', $record))
            ->assertOk()->assertJsonPath('suggestions.0.intervention.code', 'NIC-HD-001')->assertJsonPath('suggestions.0.strength', 'strong');
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nic_suggestions_viewed']);
    }
}
