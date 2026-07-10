<?php

namespace Tests\Feature\Inventory;

use App\Models\Audit\AuditLog;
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
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Services\InventoryAlertService;
use App\Modules\Inventory\Services\InventoryConsumptionService;
use App\Modules\Inventory\Services\InventoryCountService;
use App\Modules\Inventory\Services\InventoryItemService;
use App\Modules\Inventory\Services\InventoryMovementService;
use App\Modules\Inventory\Services\InventoryTransferService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $actor;

    private InventoryLocation $warehouse;

    private InventoryLocation $dialysisRoom;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Estoque'));
        $this->actor = $this->userWithRole('inventory_manager');
        $this->warehouse = InventoryLocation::query()->create(['unit_id' => $this->unitId, 'name' => 'Almoxarifado', 'code' => 'ALM', 'location_type' => InventoryLocationType::Warehouse->value, 'active' => true]);
        $this->dialysisRoom = InventoryLocation::query()->create(['unit_id' => $this->unitId, 'name' => 'Sala HD', 'code' => 'HD', 'location_type' => InventoryLocationType::DialysisRoom->value, 'active' => true]);
    }

    public function test_create_item_batch_entry_exit_negative_block_and_audit(): void
    {
        $item = app(InventoryItemService::class)->create($this->itemData('Dialisador', 'DIA'), $this->actor);
        $batch = InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $item->id, 'location_id' => $this->warehouse->id, 'batch_number' => 'L001', 'expiration_date' => today()->addMonths(6), 'quantity_available' => 10, 'status' => InventoryBatchStatus::Available->value]);

        app(InventoryMovementService::class)->entry($item, ['batch_id' => $batch->id, 'quantity' => 5, 'unit_id' => $this->unitId], $this->actor);
        $this->assertSame('15.000', $batch->refresh()->quantity_available);

        app(InventoryMovementService::class)->exit($item, ['batch_id' => $batch->id, 'quantity' => 4, 'unit_id' => $this->unitId], $this->actor);
        $this->assertSame('11.000', $batch->refresh()->quantity_available);

        $this->expectException(ValidationException::class);
        app(InventoryMovementService::class)->exit($item, ['batch_id' => $batch->id, 'quantity' => 99, 'unit_id' => $this->unitId], $this->actor);
        $this->assertTrue(AuditLog::query()->where('event', 'inventory.movement_exit')->exists());
    }

    public function test_fefo_and_expired_batch_block(): void
    {
        $item = InventoryItem::query()->create($this->itemData('Linha arterial', 'LIN'));
        $old = $this->batch($item, 'OLD', 5, today()->addDays(5));
        $new = $this->batch($item, 'NEW', 5, today()->addDays(30));

        app(InventoryMovementService::class)->exit($item, ['quantity' => 6, 'unit_id' => $this->unitId], $this->actor);
        $this->assertSame('0.000', $old->refresh()->quantity_available);
        $this->assertSame('4.000', $new->refresh()->quantity_available);

        $expired = $this->batch($item, 'EXP', 2, today()->subDay());
        $this->expectException(ValidationException::class);
        app(InventoryMovementService::class)->exit($item, ['batch_id' => $expired->id, 'quantity' => 1, 'unit_id' => $this->unitId], $this->actor);
    }

    public function test_transfer_count_adjustment_session_consumption_alerts_dashboard_rbac_and_multiunit(): void
    {
        $item = InventoryItem::query()->create($this->itemData('Heparina', 'HEP', ['controlled' => true, 'medication' => true, 'minimum_stock' => 5]));
        $batch = $this->batch($item, 'HEP1', 8, today()->addDays(20));

        $transfer = app(InventoryTransferService::class)->request(['unit_id' => $this->unitId, 'item_id' => $item->id, 'batch_id' => $batch->id, 'from_location_id' => $this->warehouse->id, 'to_location_id' => $this->dialysisRoom->id, 'requested_quantity' => 2], $this->actor);
        app(InventoryTransferService::class)->approve($transfer, $this->actor);
        app(InventoryTransferService::class)->complete($transfer->refresh(), $this->actor);
        $this->assertSame('6.000', $batch->refresh()->quantity_available);

        $count = app(InventoryCountService::class)->create(['unit_id' => $this->unitId, 'item_id' => $item->id, 'batch_id' => $batch->id, 'location_id' => $this->warehouse->id, 'expected_quantity' => 6, 'counted_quantity' => 5], $this->actor);
        app(InventoryCountService::class)->adjust($count, $this->actor, 'Ajuste físico conferido');
        $this->assertSame('5.000', $batch->refresh()->quantity_available);

        $session = $this->hdSession();
        app(InventoryConsumptionService::class)->consumeForSession($session, $item, 1, $this->actor, ['batch_id' => $batch->id]);
        $this->assertTrue(DB::table('inventory_movements')->where('hemodialysis_session_id', $session->id)->exists());

        $alerts = app(InventoryAlertService::class)->alerts($this->unitId);
        $this->assertNotEmpty($alerts['expiring_batches']);
        $this->assertContains('inventory_low_stock', app(DashboardOverviewService::class)->getExecutiveMetrics($this->actor)->pluck('key')->all());

        $auditor = $this->userWithRole('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('inventory.dashboard'))->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->post(route('inventory.movements.entry'), ['item_id' => $item->id, 'batch_id' => $batch->id, 'quantity' => 1])->assertForbidden();

        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Estoque'));
        InventoryItem::query()->create($this->itemData('Outro item', 'OUT', ['unit_id' => $otherUnit]));
        $this->actingAs($this->actor)->withSession(['current_unit_id' => $this->unitId])->get(route('inventory.items.index'))->assertOk()->assertDontSee('Outro item');
    }

    public function test_inventory_item_and_batch_creation_are_bound_to_current_unit(): void
    {
        $otherUnit = DB::table('units')->insertGetId($this->unitData('Outra Unidade Estoque'));

        $this->actingAs($this->actor)
            ->withSession(['current_unit_id' => $this->unitId])
            ->post(route('inventory.items.store'), $this->itemData('Item forjado', 'FORJ', ['unit_id' => $otherUnit]))
            ->assertSessionHasErrors('unit_id');

        $this->actingAs($this->actor)
            ->withSession(['current_unit_id' => $this->unitId])
            ->post(route('inventory.items.store'), $this->itemData('Item corrente', 'FORJ'))
            ->assertRedirect();

        $item = InventoryItem::query()->where('code', 'FORJ')->firstOrFail();
        $this->assertSame($this->unitId, (int) $item->unit_id);

        $otherItem = InventoryItem::query()->create($this->itemData('Item externo', 'EXT', ['unit_id' => $otherUnit]));
        $this->actingAs($this->actor)
            ->withSession(['current_unit_id' => $this->unitId])
            ->post(route('inventory.batches.store'), [
                'unit_id' => $this->unitId,
                'item_id' => $otherItem->id,
                'location_id' => $this->warehouse->id,
                'batch_number' => 'EXT-001',
                'quantity_available' => 3,
            ])
            ->assertSessionHasErrors('item_id');
    }

    private function itemData(string $name, string $code, array $overrides = []): array
    {
        return array_merge(['unit_id' => $this->unitId, 'name' => $name, 'code' => $code, 'item_type' => InventoryItemType::DialysisSupply->value, 'unit_of_measure' => InventoryUnitOfMeasure::Unit->value, 'dialysis_supply' => true, 'requires_batch' => true, 'requires_expiration' => true, 'minimum_stock' => 2, 'active' => true], $overrides);
    }

    private function batch(InventoryItem $item, string $number, float $quantity, $expiration): InventoryBatch
    {
        return InventoryBatch::query()->create(['unit_id' => $this->unitId, 'item_id' => $item->id, 'location_id' => $this->warehouse->id, 'batch_number' => $number, 'expiration_date' => $expiration, 'quantity_available' => $quantity, 'status' => InventoryBatchStatus::Available->value]);
    }

    private function hdSession(): HemodialysisSession
    {
        $patient = Patient::query()->create(['unit_id' => $this->unitId, 'full_name' => 'Paciente Estoque', 'registration_number' => 'INV-'.uniqid(), 'birth_date' => now()->subYears(50), 'gender' => PatientGender::Female->value, 'status' => PatientStatus::Active->value, 'active' => true, 'lgpd_consent' => true]);

        return HemodialysisSession::query()->create(['unit_id' => $this->unitId, 'patient_id' => $patient->id, 'session_number' => 'HD-INV', 'session_date' => today(), 'shift' => HemodialysisSessionShift::Morning->value, 'status' => HemodialysisSessionStatus::InProgress->value, 'session_type' => HemodialysisSessionType::Routine->value]);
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
