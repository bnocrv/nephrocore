<?php

namespace Tests\Feature\NursingSAE;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use Database\Seeders\NandaSeeder;
use Database\Seeders\SecuritySeeder;

class NandaSuggestionTest extends NursingSAETest
{
    public function test_suggestion_uses_clinical_context_with_transparent_score(): void
    {
        $this->seed(SecuritySeeder::class);
        $this->seed(NandaSeeder::class);
        $unitId = $this->unit('NANDA Suggest');
        $nurse = $this->user('nurse');
        $patient = $this->patient($unitId);
        $session = $this->hdSession($patient);
        $session->measurements()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'measured_at' => now(), 'systolic_bp' => 82]);
        $record = NursingSAERecord::query()->create(['unit_id' => $unitId, 'patient_id' => $patient->id, 'session_id' => $session->id, 'status' => 'open', 'opened_by' => $nurse->id, 'opened_at' => now()]);
        $record->riskAssessments()->create(['risk_type' => 'hemodynamic_instability', 'score' => 9, 'classification' => 'critical', 'assessed_by' => $nurse->id, 'assessed_at' => now()]);

        $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])
            ->getJson(route('nursing-sae.nanda.suggestions', $record))
            ->assertOk()
            ->assertJsonPath('suggestions.0.diagnosis.code', 'NHD-010')
            ->assertJsonPath('suggestions.0.strength', 'strong');

        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.nanda_suggestions_viewed']);
    }
}
