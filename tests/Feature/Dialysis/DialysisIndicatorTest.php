<?php

namespace Tests\Feature\Dialysis;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\DialysisAdequacyStatus;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Jobs\CalculateSessionIndicatorsJob;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\DialysisSessionIndicator;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use App\Modules\Dialysis\Services\DialysisIndicatorService;
use App\Modules\Dialysis\Services\PatientDialysisTrendService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DialysisIndicatorTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Indicadores'));
    }

    public function test_completed_session_dispatches_job_and_job_persists_indicator(): void
    {
        Queue::fake();
        $session = $this->hdSession(['status' => HemodialysisSessionStatus::Scheduled->value, 'ended_at' => null]);
        $session->update(['status' => HemodialysisSessionStatus::Completed->value, 'ended_at' => now()]);

        Queue::assertPushed(CalculateSessionIndicatorsJob::class);

        app(DialysisIndicatorService::class)->calculateForSession($session->refresh(), $this->labInputs());
        $this->assertDatabaseHas('dialysis_session_indicators', ['session_id' => $session->id, 'overall_adequacy_status' => DialysisAdequacyStatus::Adequate->value]);
    }

    public function test_indicator_screens_lab_data_rbac_multiunit_and_export(): void
    {
        $doctor = $this->userWithRole('doctor');
        $operator = $this->userWithRole('operator');
        $admin = $this->userWithRole('administrator');
        $session = $this->hdSession(['prescribed_by' => $doctor->id]);
        app(DialysisIndicatorService::class)->calculateForSession($session, $this->labInputs());

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.sessions.indicators.show', $session))
            ->assertOk()
            ->assertSee('Kt/V Daugirdas II');

        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sessions.indicators.calculate', $session))
            ->assertForbidden();

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.sessions.lab-data.edit', $session))
            ->assertOk()
            ->assertSee('BUN pré-diálise');

        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.sessions.lab-data.store', $session), $this->labInputs(['post_bun_mg_dl' => 35]))
            ->assertRedirect(route('dialysis.sessions.indicators.show', $session));
        $this->assertDatabaseHas('audit_logs', ['event' => 'dialysis_indicators.lab_data_saved']);

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Indicadores'));
        $other = $this->hdSession(['unit_id' => $otherUnit, 'session_number' => 'HD-OUT']);
        $this->actingAs($doctor)->withSession(['current_unit_id' => $this->unitId])
            ->get(route('dialysis.sessions.indicators.show', $other))
            ->assertForbidden();

        $this->actingAs($admin)->withSession(['current_unit_id' => $this->unitId])
            ->post(route('dialysis.adequacy-report.export'))
            ->assertOk();
    }

    public function test_severe_inadequacy_creates_critical_event_and_trend(): void
    {
        $doctor = $this->userWithRole('doctor');
        $patient = $this->patient();

        for ($i = 0; $i < 3; $i++) {
            $session = $this->hdSession(['patient_id' => $patient->id, 'session_number' => 'HD-BAD-'.$i, 'prescribed_by' => $doctor->id, 'session_date' => today()->subDays(3 - $i)]);
            CalculateSessionIndicatorsJob::dispatchSync($session->id, 'manual_trigger', $this->labInputs(['post_bun_mg_dl' => 70]));
        }

        $this->assertTrue(HemodialysisSessionIncident::query()->where('status', HemodialysisIncidentStatus::Open->value)->where('metadata->source', 'dialysis_indicators')->exists());

        $trend = app(PatientDialysisTrendService::class)->calculateTrend($patient, 'last_3_sessions');
        $this->assertContains($trend->risk_level, ['high', 'critical']);
    }

    private function hdSession(array $overrides = []): HemodialysisSession
    {
        $patient = isset($overrides['patient_id']) ? Patient::query()->find($overrides['patient_id']) : $this->patient($overrides['unit_id'] ?? $this->unitId);
        $prescription = DialysisPrescription::query()->create([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'prescription_number' => 'RX-'.uniqid(),
            'title' => 'Prescrição HD',
            'status' => DialysisPrescriptionStatus::Active->value,
            'version' => 1,
            'is_current' => true,
            'prescribed_at' => now(),
            'valid_from' => today(),
            'session_duration_minutes' => 240,
            'target_ultrafiltration' => 2500,
            'blood_flow_rate' => 350,
            'dialysate_flow_rate' => 500,
            'anticoagulation_type' => 'heparin',
        ]);

        $session = HemodialysisSession::query()->create(array_merge([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'session_number' => 'HD-'.uniqid(),
            'session_date' => today(),
            'shift' => HemodialysisSessionShift::Morning->value,
            'status' => HemodialysisSessionStatus::Completed->value,
            'session_type' => HemodialysisSessionType::Routine->value,
            'scheduled_start_at' => now()->subHours(4),
            'scheduled_end_at' => now(),
            'started_at' => now()->subHours(4),
            'ended_at' => now(),
            'target_ultrafiltration' => 2500,
            'achieved_ultrafiltration' => 2500,
            'pre_weight' => 72.5,
            'post_weight' => 70,
            'dry_weight' => 70,
        ], $overrides));

        DB::table('hemodialysis_session_prescriptions')->insert([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'unit_id' => $session->unit_id,
            'patient_id' => $session->patient_id,
            'hemodialysis_session_id' => $session->id,
            'dialysis_prescription_id' => $prescription->id,
            'status' => 'applied',
            'prescription_snapshot' => json_encode($prescription->snapshot()),
            'applied_at' => now(),
            'created_by' => $overrides['prescribed_by'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $session->refresh();
    }

    private function patient(?int $unitId = null): Patient
    {
        return Patient::query()->create(['unit_id' => $unitId ?? $this->unitId, 'full_name' => 'Paciente Indicador', 'registration_number' => 'IND-'.uniqid(), 'birth_date' => now()->subYears(50), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
    }

    private function labInputs(array $overrides = []): array
    {
        return array_merge(['pre_bun_mg_dl' => 90, 'post_bun_mg_dl' => 28, 'pre_weight_kg' => 72.5, 'post_weight_kg' => 70, 'dry_weight_kg' => 70], $overrides);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true, 'must_change_password' => false, 'password_changed_at' => now()]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->syncRoles([$role->name]);
        $user->legacyRoles()->syncWithoutDetaching([$role->id]);
        return $user->refresh();
    }

    private function unitData(string $name): array
    {
        $data = ['name' => $name, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('units', 'is_active')) $data['is_active'] = true;
        if (Schema::hasColumn('units', 'active')) $data['active'] = true;
        return $data;
    }
}
