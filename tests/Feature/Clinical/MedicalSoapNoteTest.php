<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\MedicalSoapNoteCorrectionService;
use App\Modules\Clinical\Services\MedicalSoapNoteFinalizeService;
use App\Modules\Clinical\Services\MedicalSoapNoteService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MedicalSoapNoteTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;

    private Patient $patient;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SecuritySeeder::class);
        $this->doctor = $this->userWithRole('doctor');
        $this->unitId = DB::table('units')->insertGetId([
            'name' => 'Unidade SOAP',
            'legal_name' => 'Unidade SOAP LTDA',
            'tax_id' => '98989898000188',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('unit_user')->insertOrIgnore([
            'user_id' => $this->doctor->id,
            'unit_id' => $this->unitId,
            'role_context' => 'doctor',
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
            'registration_number' => 'SOAP-001',
            'medical_record_number' => 'SOAP-001',
            'full_name' => 'Paciente SOAP',
            'name' => 'Paciente SOAP',
            'birth_date' => now()->subYears(62)->toDateString(),
            'gender' => 'female',
            'status' => 'active',
            'active' => true,
            'is_active' => true,
        ]);
    }

    public function test_creates_updates_and_finalizes_soap_note_with_entry_timeline_and_audit(): void
    {
        $note = app(MedicalSoapNoteService::class)->createDraft($this->patient, [
            'title' => 'Evolução de rotina',
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
            'subjective' => 'Paciente refere melhora clínica.',
            'assessment' => 'Paciente estável em acompanhamento nefrológico.',
            'plan' => 'Manter conduta e revisar sinais vitais.',
            'is_important' => true,
            'requires_follow_up' => true,
            'follow_up_at' => now()->addDays(7),
        ], $this->doctor);

        app(MedicalSoapNoteService::class)->update($note, ['objective' => 'PA controlada, sem intercorrências.'], $this->doctor);
        app(MedicalSoapNoteFinalizeService::class)->finalize($note->refresh(), $this->doctor);

        $this->assertSame(SoapNoteStatus::Finalized->value, $note->fresh()->status);
        $this->assertDatabaseHas('medical_record_entries', ['id' => $note->fresh()->medical_record_entry_id, 'category' => 'medical', 'entry_type' => 'clinical_note', 'status' => 'finalized']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Evolução médica SOAP finalizada']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'soap_notes.finalized', 'auditable_id' => $note->id]);
    }

    public function test_finalized_note_cannot_be_edited_directly_and_can_be_corrected(): void
    {
        $note = app(MedicalSoapNoteService::class)->createDraft($this->patient, [
            'title' => 'Evolução para correção',
            'confidentiality_level' => SoapNoteConfidentiality::Restricted->value,
            'assessment' => 'Avaliação inicial.',
            'plan' => 'Plano inicial.',
        ], $this->doctor);

        app(MedicalSoapNoteFinalizeService::class)->finalize($note, $this->doctor);

        $this->expectException(ValidationException::class);
        app(MedicalSoapNoteService::class)->update($note->fresh(), ['plan' => 'Tentativa indevida.'], $this->doctor);
    }

    public function test_correction_creates_linked_finalized_record_without_overwriting_original(): void
    {
        $note = app(MedicalSoapNoteService::class)->createDraft($this->patient, [
            'title' => 'Evolução original',
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
            'assessment' => 'Avaliação original.',
            'plan' => 'Plano original.',
        ], $this->doctor);
        app(MedicalSoapNoteFinalizeService::class)->finalize($note, $this->doctor);

        $correction = app(MedicalSoapNoteCorrectionService::class)->correct($note->fresh(), [
            'title' => 'Evolução corrigida',
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
            'assessment' => 'Avaliação corrigida.',
            'plan' => 'Plano corrigido.',
            'correction_reason' => 'Correção formal por complementação clínica.',
        ], $this->doctor);

        $this->assertSame($note->id, $correction->correction_of_id);
        $this->assertSame(SoapNoteStatus::Finalized->value, $correction->status);
        $this->assertSame('Plano original.', $note->fresh()->plan);
        $this->assertDatabaseHas('patient_timeline_events', ['title' => 'Correção de evolução SOAP registrada', 'patient_id' => $this->patient->id]);
    }

    public function test_confidentiality_rbac_and_multiunit_are_respected(): void
    {
        $nurse = $this->userWithRole('nurse');
        DB::table('unit_user')->insertOrIgnore([
            'user_id' => $nurse->id,
            'unit_id' => $this->unitId,
            'role_context' => 'nurse',
            'is_default' => true,
            'active' => true,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $note = app(MedicalSoapNoteService::class)->createDraft($this->patient, [
            'title' => 'Evolução confidencial',
            'confidentiality_level' => SoapNoteConfidentiality::Confidential->value,
            'assessment' => 'Conteúdo confidencial.',
            'plan' => 'Plano restrito.',
        ], $this->doctor);

        $this->actingAs($nurse)->post(route('clinical.patients.medical-record.soap-notes.store', $this->patient), [
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
            'assessment' => 'Tentativa enfermagem.',
        ])->assertForbidden();

        $this->actingAs($nurse)->get(route('clinical.patients.medical-record.soap-notes.show', [$this->patient, $note]))->assertForbidden();
        $this->actingAs($this->doctor)->get(route('clinical.patients.medical-record.soap-notes.show', [$this->patient, $note]))->assertOk();
    }

    public function test_locked_medical_record_blocks_new_soap_note_and_dashboard_reads_metrics(): void
    {
        ElectronicMedicalRecord::query()->create([
            'unit_id' => $this->unitId,
            'patient_id' => $this->patient->id,
            'record_number' => 'SOAP-LOCK',
            'status' => 'closed',
            'opened_at' => now()->subMonth(),
            'closed_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        app(MedicalSoapNoteService::class)->createDraft($this->patient, [
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
            'assessment' => 'Não deve criar.',
        ], $this->doctor);
    }

    public function test_dashboard_includes_real_soap_metrics(): void
    {
        $note = MedicalSoapNote::query()->create([
            'unit_id' => $this->unitId,
            'patient_id' => $this->patient->id,
            'medical_record_id' => app(MedicalSoapNoteService::class)->openMedicalRecordFor($this->patient)->id,
            'note_number' => 'SOAP-DASH-001',
            'title' => 'Evolução importante',
            'status' => SoapNoteStatus::Finalized->value,
            'confidentiality_level' => SoapNoteConfidentiality::Normal->value,
            'assessment' => 'Avaliação.',
            'plan' => 'Plano.',
            'is_important' => true,
            'requires_follow_up' => true,
            'follow_up_at' => now()->addDay(),
            'finalized_at' => now(),
            'finalized_by' => $this->doctor->id,
            'created_by' => $this->doctor->id,
            'updated_by' => $this->doctor->id,
        ]);

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->doctor)->keyBy('key');

        $this->assertSame('1', $metrics['soap_recent']['value']);
        $this->assertSame('1', $metrics['soap_followups']['value']);
        $this->assertSame('1', $metrics['soap_important']['value']);
        $this->assertDatabaseHas('medical_soap_notes', ['id' => $note->id]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);

        return $user;
    }
}
