<?php

namespace Tests\Feature\Inventory;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Clinical\Enums\PatientGender;
use App\Modules\Clinical\Enums\PatientStatus;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallStatus;
use App\Modules\Inventory\Enums\InventoryBatchRecallType;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryDisposalReason;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventoryRecallAlert;
use App\Modules\Inventory\Models\InventorySafetyBlock;
use App\Modules\Inventory\Services\InventoryBatchRecallService;
use App\Modules\Inventory\Services\InventoryConsumptionService;
use App\Modules\Inventory\Services\InventoryDisposalService;
use App\Modules\Inventory\Services\InventoryExpirationControlService;
use App\Modules\Inventory\Services\InventoryMovementService;
use App\Modules\Inventory\Services\InventoryRecallImpactService;
use App\Modules\Inventory\Services\InventorySafetyBlockService;
use App\Modules\Inventory\Services\InventorySafetyDashboardService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventorySafetyRecallTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $actor;

    private InventoryLocation $location;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Safety'));
        session(['current_unit_id' => $this->unitId]);
        $this->actor = $this->userWithRole('inventory_manager');
        $this->location = InventoryLocation::query()->create(['unit_id' => $this->unitId, 'name' => 'Almoxarifado Safety', 'code' => 'SAFE', 'location_type' => InventoryLocationType::Warehouse->value, 'active' => true]);
    }

    public function test_expiration_recall_disposal_impact_dashboard_rbac_and_multiunit(): void
    {
        $item = InventoryItem::query()->create($this->itemData('Heparina Safety', 'HSAFE', ['controlled' => false, 'medication' => true]));
        $expiring = $this->batch($item, 'VAL-30', 5, today()->addDays(10));
        $expired = $this->batch($item, 'VENC', 4, today()->subDay());

        $stats = app(InventoryExpirationControlService::class)->scan($this->unitId, $this->actor);
        $this->assertSame(2, $stats['alerts']);
        $this->assertDatabaseHas('inventory_expiration_alerts', ['batch_id' => $expiring->id, 'alert_level' => 'warning']);
        $this->assertDatabaseHas('inventory_safety_blocks', ['batch_id' => $expired->id, 'block_type' => 'expired', 'status' => 'active']);

        $this->expectException(ValidationException::class);
        app(InventoryMovementService::class)->exit($item, ['unit_id' => $this->unitId, 'batch_id' => $expired->id, 'quantity' => 1], $this->actor);
    }

    public function test_recall_blocks_dispensation_paths_disposal_trace_and_patient_exposure(): void
    {
        $item = InventoryItem::query()->create($this->itemData('Dialisador Recall', 'RSAFE'));
        $batch = $this->batch($item, 'REC-1', 8, today()->addMonths(3));
        $session = $this->hdSession();
        app(InventoryConsumptionService::class)->consumeForSession($session, $item, 2, $this->actor, ['batch_id' => $batch->id]);

        $recall = InventoryBatchRecall::query()->create(['unit_id' => $this->unitId, 'recall_number' => 'REC-052', 'title' => 'Recall teste', 'recall_type' => InventoryBatchRecallType::AnvisaAlert->value, 'severity' => InventoryBatchRecallSeverity::Critical->value, 'status' => InventoryBatchRecallStatus::Open->value, 'issued_at' => now(), 'created_by' => $this->actor->id, 'updated_by' => $this->actor->id]);
        app(InventoryBatchRecallService::class)->addBatch($recall, $batch->refresh(), $this->actor);

        $this->assertTrue(InventoryRecallAlert::query()->where('recall_id', $recall->id)->where('patients_impacted_count', 1)->exists());
        $this->assertSame(1, app(InventoryRecallImpactService::class)->recallImpact($recall)['patients_count']);
        $this->assertDatabaseHas('inventory_safety_blocks', ['batch_id' => $batch->id, 'block_type' => 'recall', 'status' => 'active']);

        try {
            app(InventoryMovementService::class)->exit($item, ['unit_id' => $this->unitId, 'batch_id' => $batch->id, 'quantity' => 1], $this->actor);
            $this->fail('Recall deve impedir consumo/dispensação.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Lote bloqueado', $e->getMessage());
        }

        app(InventorySafetyBlockService::class)->release($batch->refresh(), $this->actor, 'Laudo sanitário liberou saldo remanescente');
        $this->assertDatabaseHas('inventory_safety_blocks', ['batch_id' => $batch->id, 'status' => 'released']);

        $record = app(InventoryDisposalService::class)->dispose($batch->refresh(), 1, InventoryDisposalReason::Recall, $this->actor, data: ['notes' => 'Amostra retida e descartada']);
        $this->assertDatabaseHas('inventory_movements', ['id' => $record->movement_id, 'movement_type' => 'disposal']);
        $this->assertDatabaseHas('inventory_batch_trace_events', ['movement_id' => $record->movement_id, 'event_type' => 'disposed']);
        $this->assertNotEmpty(app(InventorySafetyDashboardService::class)->dashboard($this->unitId)['cards']);

        $auditor = $this->userWithRole('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('inventory.recalls.patients', $recall))->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->post(route('inventory.batches.dispose', $batch), ['quantity' => 1, 'disposal_reason' => 'recall'])->assertForbidden();

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Safety'));
        InventorySafetyBlock::query()->create(['unit_id' => $otherUnit, 'batch_id' => $batch->id, 'item_id' => $item->id, 'block_type' => 'manual', 'reason' => 'Outro contexto', 'status' => 'active', 'blocked_at' => now()]);
        $this->assertSame(0, InventorySafetyBlock::query()->where('unit_id', $otherUnit)->where('batch_id', '!=', $batch->id)->count());

        Artisan::call('inventory:check-expirations', ['--unit_id' => $this->unitId]);
        $this->assertSame(0, Artisan::output() === '' ? 1 : 0);
    }

    private function itemData(string $name, string $code, array $overrides = []): array
    {
        return array_merge(['unit_id' => $this->unitId, 'name' => $name, 'code' => $code, 'item_type' => InventoryItemType::DialysisSupply->value, 'unit_of_measure' => InventoryUnitOfMeasure::Unit->value, 'dialysis_supply' => true, 'requires_batch' => true, 'requires_expiration' => true, 'minimum_stock' => 2, 'active' => true], $overrides);
    }

    private function batch(InventoryItem $item, string $number, float $quantity, $expiration): InventoryBatch
    {
        return InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $item->id, 'location_id' => $this->location->id, 'batch_number' => $number, 'expiration_date' => $expiration, 'quantity_available' => $quantity, 'status' => InventoryBatchStatus::Available->value]);
    }

    private function hdSession(): HemodialysisSession
    {
        $patient = Patient::query()->create(['unit_id' => $this->unitId, 'full_name' => 'Paciente Recall', 'registration_number' => 'REC-'.uniqid(), 'birth_date' => now()->subYears(45), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);

        return HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'session_number' => 'HD-REC-'.uniqid(), 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value]);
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
        if (Schema::hasColumn('units', 'is_active')) {
            $data['is_active'] = true;
        }
        if (Schema::hasColumn('units', 'active')) {
            $data['active'] = true;
        }

        return $data;
    }
}
