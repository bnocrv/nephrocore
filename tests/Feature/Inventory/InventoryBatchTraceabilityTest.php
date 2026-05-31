<?php

namespace Tests\Feature\Inventory;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallType;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Enums\InventoryTraceReportType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Services\InventoryBatchQuarantineService;
use App\Modules\Inventory\Services\InventoryBatchRecallService;
use App\Modules\Inventory\Services\InventoryBatchTraceReportService;
use App\Modules\Inventory\Services\InventoryBatchTraceQueryService;
use App\Modules\Inventory\Services\InventoryConsumptionService;
use App\Modules\Inventory\Services\InventoryMovementService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryBatchTraceabilityTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;
    private User $actor;
    private InventoryLocation $location;
    private InventoryItem $item;
    private InventoryBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Rastro'));
        session(['current_unit_id' => $this->unitId]);
        $this->actor = $this->userWithRole('inventory_manager');
        $this->location = InventoryLocation::query()->create(['unit_id' => $this->unitId, 'name' => 'Almoxarifado', 'code' => 'TRACE-ALM', 'location_type' => InventoryLocationType::Warehouse->value, 'active' => true]);
        $this->item = InventoryItem::query()->create($this->itemData('Dialisador Trace', 'DIA-TRACE'));
        $this->batch = InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $this->item->id, 'location_id' => $this->location->id, 'batch_number' => 'TRACE-001', 'expiration_date' => today()->addMonths(6), 'quantity_available' => 20, 'status' => InventoryBatchStatus::Available->value]);
    }

    public function test_movements_and_hd_consumption_create_batch_trace_with_patient_session_and_locations(): void
    {
        app(InventoryMovementService::class)->entry($this->item, ['batch_id' => $this->batch->id, 'quantity' => 3, 'unit_id' => $this->unitId], $this->actor);
        $session = $this->hdSession();
        app(InventoryConsumptionService::class)->consumeForSession($session, $this->item, 2, $this->actor, ['batch_id' => $this->batch->id]);

        $this->assertDatabaseHas('inventory_batch_trace_events', ['batch_id' => $this->batch->id, 'event_type' => 'received']);
        $this->assertDatabaseHas('inventory_batch_trace_events', ['batch_id' => $this->batch->id, 'event_type' => 'consumed', 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id]);

        $query = app(InventoryBatchTraceQueryService::class);
        $this->assertCount(1, $query->exposedPatients($this->batch));
        $this->assertCount(1, $query->impactedSessions($this->batch));
        $this->assertNotEmpty($query->locations($this->batch));
    }

    public function test_recall_quarantine_blocks_consumption_and_disposal_prevents_return(): void
    {
        $recall = $this->recall();
        app(InventoryBatchRecallService::class)->addBatch($recall, $this->batch, $this->actor);

        $this->expectException(ValidationException::class);
        app(InventoryMovementService::class)->exit($this->item, ['batch_id' => $this->batch->id, 'quantity' => 1, 'unit_id' => $this->unitId], $this->actor);
    }

    public function test_quarantine_disposal_report_dashboard_routes_and_rbac(): void
    {
        $batch = InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $this->item->id, 'location_id' => $this->location->id, 'batch_number' => 'TRACE-002', 'expiration_date' => today()->addMonths(5), 'quantity_available' => 8, 'status' => InventoryBatchStatus::Available->value]);
        app(InventoryBatchQuarantineService::class)->quarantine($batch, $this->actor, 'Desvio de qualidade');
        $this->assertSame(InventoryBatchStatus::Quarantined, $batch->refresh()->status);

        app(InventoryBatchQuarantineService::class)->dispose($batch, $this->actor, 'Descarte sanitário');
        $this->assertSame('0.000', $batch->refresh()->quantity_available);
        $this->expectException(ValidationException::class);
        app(InventoryMovementService::class)->entry($this->item, ['batch_id' => $batch->id, 'quantity' => 1, 'unit_id' => $this->unitId], $this->actor);
    }

    public function test_reports_dashboard_permissions_and_views(): void
    {
        app(InventoryMovementService::class)->entry($this->item, ['batch_id' => $this->batch->id, 'quantity' => 1, 'unit_id' => $this->unitId], $this->actor);
        $report = app(InventoryBatchTraceReportService::class)->generate(['unit_id' => $this->unitId, 'batch_id' => $this->batch->id, 'report_type' => InventoryTraceReportType::BatchFullTrace->value], $this->actor);
        $this->assertDatabaseHas('inventory_batch_trace_reports', ['id' => $report->id, 'batch_id' => $this->batch->id]);

        $metrics = app(DashboardOverviewService::class)->getExecutiveMetrics($this->actor)->pluck('key')->all();
        $this->assertContains('inventory_incomplete_traceability', $metrics);

        $auditor = $this->userWithRole('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('inventory.traceability.index'))->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('inventory.batches.patients', $this->batch))->assertOk();
        $operator = $this->userWithRole('operator');
        $this->actingAs($operator)->withSession(['current_unit_id' => $this->unitId])->get(route('inventory.traceability.reports'))->assertForbidden();
    }

    private function recall(): InventoryBatchRecall
    {
        return app(InventoryBatchRecallService::class)->create(['unit_id' => $this->unitId, 'recall_number' => 'TRACE-RCL', 'title' => 'Recall teste', 'recall_type' => InventoryBatchRecallType::AnvisaAlert->value, 'severity' => InventoryBatchRecallSeverity::Critical->value], $this->actor);
    }

    private function itemData(string $name, string $code): array
    {
        return ['unit_id' => $this->unitId, 'name' => $name, 'code' => $code, 'item_type' => InventoryItemType::DialysisSupply->value, 'unit_of_measure' => InventoryUnitOfMeasure::Unit->value, 'dialysis_supply' => true, 'requires_batch' => true, 'requires_expiration' => true, 'minimum_stock' => 2, 'active' => true];
    }

    private function hdSession(): HemodialysisSession
    {
        $patient = Patient::query()->create(['unit_id' => $this->unitId, 'full_name' => 'Paciente Rastro', 'registration_number' => 'TRACE-'.uniqid(), 'birth_date' => now()->subYears(55), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);
        return HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'session_number' => 'HD-TRACE-'.uniqid(), 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value]);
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
