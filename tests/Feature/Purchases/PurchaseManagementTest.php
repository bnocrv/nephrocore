<?php

namespace Tests\Feature\Purchases;

use App\Models\Security\Role;
use App\Models\User;
use App\Modules\Core\Services\DashboardOverviewService;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryLocationType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryLocation;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Services\PurchaseDashboardService;
use App\Modules\Purchases\Services\PurchaseOrderApprovalService;
use App\Modules\Purchases\Services\PurchaseOrderService;
use App\Modules\Purchases\Services\PurchaseReceiptService;
use App\Modules\Purchases\Services\PurchaseSuggestionService;
use App\Modules\Purchases\Services\SupplierQualificationService;
use Database\Seeders\SecuritySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseManagementTest extends TestCase
{
    use DatabaseTransactions;

    private int $unitId;

    private User $actor;

    private InventorySupplier $supplier;

    private InventoryItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SecuritySeeder::class);
        $this->unitId = DB::table('units')->insertGetId($this->unitData('Unidade Compras'));
        session(['current_unit_id' => $this->unitId]);
        $this->actor = $this->userWithRole('inventory_manager');
        $this->supplier = InventorySupplier::query()->create(['legal_name' => 'Fornecedor Compras', 'document' => '11.111.111/0001-11', 'active' => true]);
        InventoryLocation::query()->create(['unit_id' => $this->unitId, 'name' => 'Almoxarifado', 'code' => 'ALM-COMP', 'location_type' => InventoryLocationType::Warehouse->value, 'active' => true]);
        $this->item = InventoryItem::query()->create($this->itemData('Dialisador Compra', 'COMP-DIA'));
    }

    public function test_supplier_qualification_order_approval_receipt_stock_trace_and_dashboard(): void
    {
        $qualification = app(SupplierQualificationService::class)->qualify($this->supplier, ['unit_id' => $this->unitId, 'status' => 'approved', 'risk_level' => 'low', 'expires_at' => today()->addYear()], $this->actor);
        $this->assertSame(SupplierQualificationStatus::Approved, $qualification->status);

        $order = app(PurchaseOrderService::class)->create([
            'unit_id' => $this->unitId,
            'supplier_id' => $this->supplier->id,
            'priority' => 'emergency',
            'purchase_type' => 'emergency_purchase',
            'justification' => 'Ruptura de insumo crítico.',
            'items' => [['item_id' => $this->item->id, 'requested_quantity' => 10, 'unit_price' => 5]],
        ], $this->actor);

        app(PurchaseOrderService::class)->submit($order, $this->actor);
        app(PurchaseOrderApprovalService::class)->approve($order->refresh(), $this->actor);
        $this->assertSame(PurchaseOrderStatus::Approved, $order->refresh()->status);

        $receipt = app(PurchaseReceiptService::class)->create($order->refresh(), [
            'document_type' => 'invoice',
            'document_number' => 'NF-100',
            'items' => [[
                'purchase_order_item_id' => $order->items()->first()->id,
                'received_quantity' => 4,
                'unit_cost' => 5,
                'batch_number' => 'LOT-COMP-1',
                'expiration_date' => today()->addMonths(6),
            ]],
        ], $this->actor);

        $this->assertSame(PurchaseOrderStatus::PartiallyReceived, $order->refresh()->status);
        $this->assertDatabaseHas('inventory_batches', ['batch_number' => 'LOT-COMP-1', 'quantity_available' => 4]);
        $this->assertTrue(InventoryMovement::query()->where('reference_id', $receipt->receiptItems()->first()->id)->exists());
        $this->assertTrue(InventoryBatchTraceEvent::query()->where('reference_id', $receipt->receiptItems()->first()->id)->exists());
        $this->assertGreaterThanOrEqual(1, app(PurchaseDashboardService::class)->metrics($this->unitId)['open_orders']);
        $this->assertContains('purchase_pending_orders', app(DashboardOverviewService::class)->getExecutiveMetrics($this->actor)->pluck('key')->all());
    }

    public function test_suspended_supplier_blocks_order_and_expired_receipt_quarantines_batch(): void
    {
        app(SupplierQualificationService::class)->qualify($this->supplier, ['unit_id' => $this->unitId, 'status' => 'suspended', 'risk_level' => 'critical'], $this->actor);

        $this->expectException(ValidationException::class);
        app(PurchaseOrderService::class)->create(['unit_id' => $this->unitId, 'supplier_id' => $this->supplier->id, 'priority' => 'routine', 'purchase_type' => 'stock_replenishment'], $this->actor);
    }

    public function test_expired_received_item_goes_to_quarantine_and_suggestions_and_routes_work(): void
    {
        app(SupplierQualificationService::class)->qualify($this->supplier, ['unit_id' => $this->unitId, 'status' => 'approved', 'risk_level' => 'low'], $this->actor);
        $order = app(PurchaseOrderService::class)->create(['unit_id' => $this->unitId, 'supplier_id' => $this->supplier->id, 'priority' => 'routine', 'purchase_type' => 'stock_replenishment', 'items' => [['item_id' => $this->item->id, 'requested_quantity' => 2, 'unit_price' => 1]]], $this->actor);
        app(PurchaseOrderService::class)->submit($order, $this->actor);
        app(PurchaseOrderApprovalService::class)->approve($order->refresh(), $this->actor);
        app(PurchaseReceiptService::class)->create($order->refresh(), ['items' => [['purchase_order_item_id' => $order->items()->first()->id, 'received_quantity' => 1, 'unit_cost' => 1, 'batch_number' => 'EXP-COMP', 'expiration_date' => today()->subDay()]]], $this->actor);

        $this->assertSame(InventoryBatchStatus::Quarantined, InventoryBatch::query()->where('batch_number', 'EXP-COMP')->first()->status);

        InventoryBatch::query()->where('item_id', $this->item->id)->delete();
        $this->assertNotEmpty(app(PurchaseSuggestionService::class)->suggestions($this->unitId));

        $this->actingAs($this->actor)->withSession(['current_unit_id' => $this->unitId])->get(route('purchases.dashboard'))->assertOk();
        $auditor = $this->userWithRole('auditor');
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->get(route('purchases.orders.index'))->assertOk();
        $this->actingAs($auditor)->withSession(['current_unit_id' => $this->unitId])->post(route('purchases.orders.store'), ['supplier_id' => $this->supplier->id])->assertForbidden();
    }

    private function itemData(string $name, string $code, array $overrides = []): array
    {
        return array_merge(['unit_id' => $this->unitId, 'name' => $name, 'code' => $code, 'item_type' => InventoryItemType::DialysisSupply->value, 'unit_of_measure' => InventoryUnitOfMeasure::Unit->value, 'dialysis_supply' => true, 'requires_batch' => true, 'requires_expiration' => true, 'minimum_stock' => 5, 'reorder_point' => 8, 'active' => true], $overrides);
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
