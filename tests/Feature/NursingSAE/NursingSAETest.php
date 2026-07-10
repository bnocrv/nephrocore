<?php

namespace Tests\Feature\NursingSAE;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NursingSAETest extends TestCase
{
    use DatabaseTransactions;

    public function test_nurse_opens_sae_for_hd_session_and_records_all_steps(): void
    {
        $this->seed(SecuritySeeder::class);
        $unitId = $this->unit('SAE Test');
        $nurse = $this->user('nurse');
        $patient = $this->patient($unitId);
        $session = $this->hdSession($patient);

        $recordId = $this->actingAs($nurse)->withSession(['current_unit_id' => $unitId])
            ->postJson(route('nursing-sae.store'), ['patient_id' => $patient->id, 'session_id' => $session->id])
            ->assertCreated()
            ->json('id');

        $record = NursingSAERecord::query()->findOrFail($recordId);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.opened']);

        $this->putJson(route('nursing-sae.history.update', $record), ['main_complaint' => 'Cansaço', 'clinical_history' => 'Paciente em HD crônica.'])->assertOk();
        $diagnosisId = $this->postJson(route('nursing-sae.diagnoses.store', $record), ['title' => 'risco de hipotensão', 'priority' => 'high'])->assertCreated()->json('id');
        $planId = $this->postJson(route('nursing-sae.care-plans.store', $record), ['diagnosis_id' => $diagnosisId, 'goal' => 'Manter estabilidade hemodinâmica', 'expected_outcome' => 'PA estável durante a sessão', 'priority' => 'high', 'target_date' => today()->toDateString()])->assertCreated()->json('id');
        $prescriptionId = $this->postJson(route('nursing-sae.prescriptions.store', $record), ['care_plan_id' => $planId, 'intervention' => 'monitorar PA a cada 30 minutos', 'frequency' => '30/30 min'])->assertCreated()->json('id');
        $this->postJson(route('nursing-sae.prescriptions.check', $prescriptionId), ['status' => 'done', 'notes' => 'Realizada sem intercorrências'])->assertCreated();
        $this->postJson(route('nursing-sae.evolutions.store', $record), ['evolution_type' => 'intra_session', 'assessment' => 'Paciente estável em sessão.'])->assertCreated();
        $this->postJson(route('nursing-sae.risks.store', $record), ['risk_type' => 'hemodynamic_instability', 'score' => 8, 'classification' => 'high'])->assertCreated();

        $this->assertDatabaseHas('nursing_intervention_checks', ['prescription_id' => $prescriptionId, 'status' => 'done']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'nursing_sae.risk_assessed']);
    }

    protected function user(string $roleName): User
    {
        $u = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $r = Role::query()->where('name', $roleName)->firstOrFail();
        $u->syncRoles([$r->name]);
        $u->legacyRoles()->syncWithoutDetaching([$r->id]);

        return $u->refresh();
    }

    protected function patient(int $unitId): Patient
    {
        return Patient::query()->create(['unit_id' => $unitId, 'full_name' => 'Paciente SAE', 'registration_number' => 'SAE-'.uniqid(), 'birth_date' => now()->subYears(60), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
    }

    protected function hdSession(Patient $patient): HemodialysisSession
    {
        return HemodialysisSession::query()->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'session_number' => 'HD-SAE-'.uniqid(), 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value, 'started_at' => now()->subHour()]);
    }

    protected function unit(string $name): int
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'uuid')) {
            $data['uuid'] = (string) Str::uuid();
        } if (Schema::hasColumn('units', 'code')) {
            $data['code'] = 'U'.random_int(1000, 9999);
        } if (Schema::hasColumn('units', 'document')) {
            $data['document'] = (string) random_int(10000000000000, 99999999999999);
        } if (Schema::hasColumn('units', 'organization_id')) {
            $data['organization_id'] = DB::table('organizations')->insertGetId(['uuid' => (string) Str::uuid(), 'legal_name' => $name, 'trade_name' => $name, 'document' => (string) random_int(10000000000000, 99999999999999), 'created_at' => now(), 'updated_at' => now()]);
        } if (Schema::hasColumn('units', 'clinic_id')) {
            $data['clinic_id'] = DB::table('clinics')->insertGetId(['uuid' => (string) Str::uuid(), 'organization_id' => $data['organization_id'], 'legal_name' => $name, 'trade_name' => $name, 'document' => (string) random_int(10000000000000, 99999999999999), 'created_at' => now(), 'updated_at' => now()]);
        } if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return DB::table('units')->insertGetId($data);
    }
}
