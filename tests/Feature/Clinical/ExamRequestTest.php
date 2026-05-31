<?php

namespace Tests\Feature\Clinical;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\ExamAttachmentType;
use App\Modules\Clinical\Enums\ExamCategory;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Models\ExamCatalogItem;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\ExamRequestItemService;
use App\Modules\Clinical\Services\ExamRequestService;
use App\Modules\Clinical\Services\ExamResultAttachmentService;
use App\Modules\Clinical\Services\ExamResultService;
use App\Modules\Core\Services\DashboardOverviewService;
use Database\Seeders\ExamCatalogSeeder;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExamRequestTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;
    private Patient $patient;
    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->seed(ExamCatalogSeeder::class);
        $this->doctor = $this->userWithRole('doctor');
        $this->unitId = DB::table('units')->insertGetId(['name' => 'Unidade EX', 'legal_name' => 'Unidade EX LTDA', 'tax_id' => '98989898000177', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('unit_user')->insertOrIgnore(['user_id' => $this->doctor->id, 'unit_id' => $this->unitId, 'role_context' => 'doctor', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        session(['current_unit_id' => $this->unitId]);
        $this->patient = Patient::query()->create(['uuid' => (string) Str::uuid(), 'unit_id' => $this->unitId, 'registration_number' => 'EX-001', 'medical_record_number' => 'EX-001', 'full_name' => 'Paciente Exames', 'name' => 'Paciente Exames', 'gender' => 'female', 'status' => 'active', 'active' => true, 'is_active' => true]);
    }

    public function test_exam_flow_creates_items_results_critical_review_audit_timeline_and_dashboard(): void
    {
        $request = app(ExamRequestService::class)->create($this->patient, ['priority' => ExamRequestPriority::Urgent->value, 'clinical_indication' => 'Controle dialítico'], $this->doctor);
        $catalog = ExamCatalogItem::query()->where('name', 'Potássio')->firstOrFail();
        $item = app(ExamRequestItemService::class)->add($request, ['exam_catalog_item_id' => $catalog->id], $this->doctor);

        app(ExamRequestService::class)->submit($request->fresh(), $this->doctor);
        app(ExamResultService::class)->storeManualResult($item->fresh(), ['result_value' => '7.1', 'result_unit' => 'mEq/L', 'reference_range' => '3,5 - 5,1', 'is_abnormal' => true, 'is_critical' => true, 'critical_reason' => 'Hipercalemia crítica'], $this->doctor);
        app(ExamResultService::class)->review($item->fresh(), $this->doctor);

        $this->assertDatabaseHas('exam_requests', ['id' => $request->id, 'status' => 'reviewed']);
        $this->assertDatabaseHas('exam_request_items', ['id' => $item->id, 'is_critical' => true, 'status' => 'reviewed']);
        $this->assertDatabaseHas('medical_record_entries', ['patient_id' => $this->patient->id, 'title' => 'Solicitação de exames']);
        $this->assertDatabaseHas('medical_record_entries', ['patient_id' => $this->patient->id, 'title' => 'Resultado crítico de exame']);
        $this->assertDatabaseHas('patient_timeline_events', ['patient_id' => $this->patient->id, 'title' => 'Resultado crítico de exame']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'exam_results.critical', 'auditable_id' => $item->id]);

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->doctor)->keyBy('key');
        $this->assertSame('1', $metrics['exam_critical']['value']);
    }

    public function test_submission_requires_item_and_cancelled_request_blocks_results(): void
    {
        $request = app(ExamRequestService::class)->create($this->patient, ['priority' => ExamRequestPriority::Routine->value], $this->doctor);
        try {
            app(ExamRequestService::class)->submit($request, $this->doctor);
            $this->fail('Should block submit without items.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $item = app(ExamRequestItemService::class)->add($request->fresh(), ['exam_name' => 'Exame livre', 'category' => ExamCategory::Other->value], $this->doctor);
        app(ExamRequestService::class)->cancel($request->fresh(), 'Pedido duplicado', $this->doctor);

        $this->expectException(ValidationException::class);
        app(ExamResultService::class)->storeManualResult($item->fresh(), ['result_value' => '1'], $this->doctor);
    }

    public function test_upload_download_authorization_rbac_and_private_storage(): void
    {
        Storage::fake('local');
        $request = app(ExamRequestService::class)->create($this->patient, ['priority' => ExamRequestPriority::Routine->value], $this->doctor);
        $item = app(ExamRequestItemService::class)->add($request, ['exam_name' => 'Albumina', 'category' => ExamCategory::Biochemistry->value], $this->doctor);
        $attachment = app(ExamResultAttachmentService::class)->upload($request, UploadedFile::fake()->create('laudo.pdf', 20, 'application/pdf'), ['attachment_type' => ExamAttachmentType::PdfReport->value], $this->doctor, null, $item);

        Storage::disk('local')->assertExists($attachment->path);
        $this->assertStringStartsWith('private/exam-results', $attachment->path);
        $this->actingAs($this->doctor)->get(route('clinical.patients.medical-record.exams.attachments.download', [$this->patient, $request, $attachment]))->assertOk();

        $operator = $this->userWithRole('operator');
        DB::table('unit_user')->insertOrIgnore(['user_id' => $operator->id, 'unit_id' => $this->unitId, 'role_context' => 'operator', 'is_default' => true, 'active' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($operator)->get(route('clinical.patients.medical-record.exams.attachments.download', [$this->patient, $request, $attachment]))->assertForbidden();
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['role' => $roleName, 'active' => true, 'is_active' => true]);
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->assignRole($role);
        return $user;
    }
}
