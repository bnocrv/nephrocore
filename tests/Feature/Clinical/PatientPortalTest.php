<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientDocumentVersion;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientPortalTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $doctor;

    private Patient $patient;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->admin = $this->userWithRole('administrator');
        $this->doctor = $this->userWithRole('doctor');
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Portal Unit', 'legal_name' => 'Portal Unit LTDA', 'tax_id' => '88111111000199', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([$this->admin, $this->doctor] as $user) {
            DB::table('unit_user')->insertOrIgnore(['user_id' => $user->id, 'unit_id' => $this->unitId, 'role_context' => $user->role, 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        session(['current_unit_id' => $this->unitId]);
        $this->patient = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'PORTAL-001', 'medical_record_number' => 'PORTAL-001', 'full_name' => 'Paciente Portal', 'name' => 'Paciente Portal', 'email' => 'paciente@example.com', 'status' => 'active', 'active' => true, 'is_active' => true]);
    }

    public function test_internal_user_creates_account_and_invitation_is_accepted(): void
    {
        $this->actingAs($this->admin)->post(route('clinical.patients.portal-account.store', $this->patient), ['email' => 'paciente@example.com'])->assertRedirect();
        $account = PatientPortalAccount::query()->where('patient_id', $this->patient->id)->firstOrFail();
        $this->assertFalse($account->active);

        $this->actingAs($this->admin)->post(route('clinical.patients.portal-account.invite', $this->patient))->assertRedirect();
        $account->refresh();
        $token = $account->metadata['last_invitation_url'];
        $plain = str($token)->afterLast('/')->toString();

        $this->get(route('patient-portal.invite.show', $plain))->assertOk();
        $this->post(route('patient-portal.invite.accept', $plain), ['password' => 'Password123!', 'password_confirmation' => 'Password123!', 'terms' => '1', 'privacy' => '1'])->assertRedirect(route('patient-portal.login'));

        $this->assertTrue($account->fresh()->active);
        $this->assertNotNull($account->fresh()->terms_accepted_at);
    }

    public function test_patient_login_and_cannot_access_internal_panel(): void
    {
        $account = $this->activeAccount();
        $this->post(route('patient-portal.login.store'), ['email' => $account->email, 'password' => 'Password123!'])->assertRedirect(route('patient-portal.dashboard'));
        $this->assertAuthenticated('patient');
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_patient_can_reset_password_with_valid_token(): void
    {
        $account = $this->activeAccount();

        $this->post(route('patient-portal.password.email'), ['email' => $account->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        $resetUrl = $account->fresh()->metadata['last_password_reset_url'];
        $token = str($resetUrl)->afterLast('/')->toString();

        $this->get(route('patient-portal.password.reset', $token))->assertOk();
        $this->post(route('patient-portal.password.update'), [
            'token' => $token,
            'email' => $account->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('patient-portal.login'));

        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_portal.password_reset_completed']);
        $this->post(route('patient-portal.login.store'), ['email' => $account->email, 'password' => 'NewPassword123'])
            ->assertRedirect(route('patient-portal.dashboard'));
        $this->assertAuthenticated('patient');
    }

    public function test_patient_sees_only_released_documents_and_download_is_audited(): void
    {
        Storage::fake('local');
        $account = $this->activeAccount();
        $visible = $this->document('Laudo liberado', true);
        $hidden = $this->document('Documento restrito', false);
        $pending = $this->document('Documento pendente', true, ['status' => 'pending_review']);
        $sensitive = $this->document('Documento sensível', true, ['confidentiality_level' => 'sensitive']);

        $this->actingAs($account, 'patient')->get(route('patient-portal.documents.index'))->assertOk()->assertSee('Laudo liberado')->assertDontSee('Documento restrito');
        $this->actingAs($account, 'patient')->get(route('patient-portal.documents.download', $visible))->assertOk();
        $this->actingAs($account, 'patient')->get(route('patient-portal.documents.show', $hidden))->assertForbidden();
        $this->actingAs($account, 'patient')->get(route('patient-portal.documents.show', $pending))->assertForbidden();
        $this->actingAs($account, 'patient')->get(route('patient-portal.documents.show', $sensitive))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_portal.document_downloaded']);
    }

    public function test_patient_sees_only_released_timeline(): void
    {
        $account = $this->activeAccount();
        PatientTimelineEvent::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'event_type' => 'observation', 'category' => 'clinical', 'title' => 'Orientação liberada', 'severity' => 'info', 'visibility' => 'normal', 'patient_visible' => true, 'event_occurred_at' => now()]);
        PatientTimelineEvent::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'event_type' => 'observation', 'category' => 'clinical', 'title' => 'Nota interna', 'severity' => 'info', 'visibility' => 'restricted', 'patient_visible' => false, 'event_occurred_at' => now()]);

        $this->actingAs($account, 'patient')->get(route('patient-portal.timeline.index'))->assertOk()->assertSee('Orientação liberada')->assertDontSee('Nota interna');
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_portal.timeline_viewed']);
    }

    public function test_deactivated_account_is_blocked_and_internal_dashboard_has_metrics(): void
    {
        $account = $this->activeAccount();
        $this->actingAs($this->admin)->patch(route('clinical.patients.portal-account.deactivate', $this->patient))->assertRedirect();
        $this->post(route('patient-portal.login.store'), ['email' => $account->email, 'password' => 'Password123!'])->assertSessionHasErrors('email');
        $this->actingAs($account->fresh(), 'patient')->get(route('patient-portal.dashboard'))->assertRedirect(route('patient-portal.login'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_portal.inactive_session_blocked']);

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->admin)->pluck('key')->all();
        $this->assertContains('patient_portal_pending', $metrics);
    }

    public function test_patient_updates_lgpd_preferences_and_action_is_audited(): void
    {
        $account = $this->activeAccount();

        $this->actingAs($account, 'patient')
            ->get(route('patient-portal.preferences.index'))
            ->assertOk()
            ->assertSee('LGPD e preferências')
            ->assertSee('Solicitar exportação dos meus dados');

        $this->actingAs($account, 'patient')
            ->put(route('patient-portal.preferences.update'), [
                'email_notifications' => '1',
                'whatsapp_notifications' => '1',
                'data_export_requested' => '1',
                'restriction_request_notes' => 'Quero receber uma cópia dos dados cadastrais.',
            ])
            ->assertRedirect();

        $preferences = $account->fresh()->metadata['lgpd_preferences'];
        $this->assertTrue($preferences['email_notifications']);
        $this->assertTrue($preferences['whatsapp_notifications']);
        $this->assertTrue($preferences['data_export_requested']);
        $this->assertSame('Quero receber uma cópia dos dados cadastrais.', $preferences['restriction_request_notes']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'patient_portal.lgpd_preferences_updated']);
    }

    public function test_rbac_blocks_doctor_from_creating_patient_portal_account(): void
    {
        $this->actingAs($this->doctor)->post(route('clinical.patients.portal-account.store', $this->patient), ['email' => 'x@example.com'])->assertForbidden();
    }

    private function activeAccount(): PatientPortalAccount
    {
        return PatientPortalAccount::query()->create(['uuid' => (string) Str::uuid(), 'patient_id' => $this->patient->id, 'unit_id' => $this->unitId, 'email' => 'paciente@example.com', 'password' => Hash::make('Password123!'), 'active' => true, 'email_verified_at' => now(), 'terms_accepted_at' => now(), 'privacy_policy_accepted_at' => now()]);
    }

    private function document(string $title, bool $visible, array $overrides = []): PatientDocument
    {
        Storage::disk('local')->put("portal/{$title}.txt", 'conteudo');
        $document = PatientDocument::query()->create(array_merge(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'patient_id' => $this->patient->id, 'title' => $title, 'document_type' => 'clinical', 'status' => 'approved', 'confidentiality_level' => 'normal', 'active' => true, 'patient_visible' => $visible, 'file_path' => "portal/{$title}.txt"], $overrides));
        $version = PatientDocumentVersion::query()->create(['uuid' => (string) Str::uuid(), 'patient_document_id' => $document->id, 'version_number' => 1, 'original_name' => "{$title}.txt", 'stored_name' => "{$title}.txt", 'disk' => 'local', 'path' => "portal/{$title}.txt", 'mime_type' => 'text/plain', 'extension' => 'txt', 'size_bytes' => 8, 'checksum' => sha1($title), 'uploaded_by' => $this->admin->id, 'uploaded_at' => now()]);
        $document->forceFill(['current_version_id' => $version->id])->save();

        return $document->refresh();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $user->assignRole(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
