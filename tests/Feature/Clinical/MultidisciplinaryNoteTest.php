<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\MultidisciplinaryNoteCorrectionService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteFinalizeService;
use App\Modules\Clinical\Services\MultidisciplinaryNoteService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MultidisciplinaryNoteTest extends TestCase
{
    use DatabaseTransactions;

    private User $nurse;

    private Patient $patient;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SecuritySeeder::class);
        $this->nurse = $this->userWithRole('nurse');
        $this->unitId = DB::table('units')->insertGetId([
            'name' => 'Unidade Multi',
            'legal_name' => 'Unidade Multi LTDA',
            'tax_id' => '97979797000177',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('unit_user')->insertOrIgnore([
            'user_id' => $this->nurse->id,
            'unit_id' => $this->unitId,
            'role_context' => 'nurse',
            'is_default' => true,
            'active' => true,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        session(['current_unit_id' => $this->unitId]);

        $this->patient = Patient::query()->create([
            'uuid' => (string) Str::uuid(),
            'unit_id' => $this->unitId,
            'registration_number' => 'MULTI-001',
            'medical_record_number' => 'MULTI-001',
            'full_name' => 'Paciente Multi',
            'name' => 'Paciente Multi',
            'birth_date' => now()->subYears(50)->toDateString(),
            'gender' => 'female',
            'status' => 'active',
            'active' => true,
            'is_active' => true,
        ]);
    }

    public function test_creates_updates_and_finalizes_multidisciplinary_note(): void
    {
        $note = app(MultidisciplinaryNoteService::class)->createDraft($this->patient, [
            'discipline' => MultidisciplinaryDiscipline::Nursing->value,
            'title' => 'Evolução de enfermagem',
            'confidentiality_level' => MultidisciplinaryNoteConfidentiality::Normal->value,
            'assessment' => 'Paciente sem intercorrências no turno.',
            'plan' => 'Manter cuidados e orientações.',
            'structured_data' => ['observed_signs' => 'Sem sinais de instabilidade.', 'care_performed' => 'Curativo conferido.'],
            'is_important' => true,
            'requires_follow_up' => true,
            'follow_up_at' => now()->addDays(2),
            'follow_up_reason' => 'Reavaliar resposta às orientações.',
        ], $this->nurse);

        app(MultidisciplinaryNoteService::class)->update($note, ['professional_notes' => 'Paciente orientada e colaborativa.'], $this->nurse);
        app(MultidisciplinaryNoteFinalizeService::class)->finalize($note->refresh(), $this->nurse);

        $this->assertSame(MultidisciplinaryNoteStatus::Finalized->value, $note->fresh()->status);
        $this->assertDatabaseHas('medical_record_entries', ['id' => $note->fresh()->medical_record_entry_id, 'category' => 'multidisciplinary', 'entry_type' => 'nursing_note']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Nota multidisciplinar finalizada']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'multidisciplinary_notes.finalized', 'auditable_id' => $note->id]);
    }

    public function test_finalized_note_cannot_be_edited_and_correction_preserves_original(): void
    {
        $note = app(MultidisciplinaryNoteService::class)->createDraft($this->patient, [
            'discipline' => MultidisciplinaryDiscipline::Nursing->value,
            'confidentiality_level' => MultidisciplinaryNoteConfidentiality::Restricted->value,
            'assessment' => 'Avaliação original.',
            'plan' => 'Plano original.',
        ], $this->nurse);
        app(MultidisciplinaryNoteFinalizeService::class)->finalize($note, $this->nurse);

        try {
            app(MultidisciplinaryNoteService::class)->update($note->fresh(), ['plan' => 'Tentativa indevida.'], $this->nurse);
            $this->fail('Finalized note should not be editable.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $correction = app(MultidisciplinaryNoteCorrectionService::class)->correct($note->fresh(), [
            'discipline' => MultidisciplinaryDiscipline::Nursing->value,
            'confidentiality_level' => MultidisciplinaryNoteConfidentiality::Restricted->value,
            'assessment' => 'Avaliação corrigida.',
            'plan' => 'Plano corrigido.',
            'correction_reason' => 'Complementação formal da evolução de enfermagem.',
        ], $this->nurse);

        $this->assertSame($note->id, $correction->correction_of_id);
        $this->assertSame('Plano original.', $note->fresh()->plan);
        $this->assertDatabaseHas('patient_timeline_events', ['title' => 'Correção de nota multidisciplinar registrada', 'patient_id' => $this->patient->id]);
    }

    public function test_discipline_permission_and_confidentiality_are_enforced(): void
    {
        $this->expectException(ValidationException::class);
        app(MultidisciplinaryNoteService::class)->createDraft($this->patient, [
            'discipline' => MultidisciplinaryDiscipline::Nutrition->value,
            'confidentiality_level' => MultidisciplinaryNoteConfidentiality::Normal->value,
            'assessment' => 'Tentativa sem permissão de nutrição.',
        ], $this->nurse);
    }

    public function test_confidential_note_denies_user_without_permission_and_dashboard_reads_metrics(): void
    {
        $doctor = $this->userWithRole('doctor');
        DB::table('unit_user')->insertOrIgnore([
            'user_id' => $doctor->id,
            'unit_id' => $this->unitId,
            'role_context' => 'doctor',
            'is_default' => true,
            'active' => true,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $note = MultidisciplinaryNote::query()->create([
            'unit_id' => $this->unitId,
            'patient_id' => $this->patient->id,
            'medical_record_id' => app(MultidisciplinaryNoteService::class)->openMedicalRecordFor($this->patient)->id,
            'note_number' => 'MULTI-DASH-001',
            'discipline' => MultidisciplinaryDiscipline::Nursing->value,
            'status' => MultidisciplinaryNoteStatus::Finalized->value,
            'confidentiality_level' => MultidisciplinaryNoteConfidentiality::Confidential->value,
            'assessment' => 'Nota confidencial.',
            'plan' => 'Plano confidencial.',
            'is_important' => true,
            'requires_follow_up' => true,
            'follow_up_at' => now()->addDay(),
            'finalized_at' => now(),
            'finalized_by' => $this->nurse->id,
            'created_by' => $this->nurse->id,
            'updated_by' => $this->nurse->id,
        ]);

        $this->actingAs($this->nurse)->get(route('clinical.patients.medical-record.multidisciplinary-notes.show', [$this->patient, $note]))->assertForbidden();
        $this->actingAs($doctor)->get(route('clinical.patients.medical-record.multidisciplinary-notes.show', [$this->patient, $note]))->assertOk();

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->nurse)->keyBy('key');
        $this->assertSame('1', $metrics['multi_recent']['value']);
        $this->assertSame('1', $metrics['multi_followups']['value']);
        $this->assertSame('1', $metrics['multi_important']['value']);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);

        return $user;
    }
}
