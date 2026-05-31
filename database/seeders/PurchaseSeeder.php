<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\PurchaseOrderPriority;
use App\Modules\Purchases\Enums\PurchaseType;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Services\PurchaseOrderApprovalService;
use App\Modules\Purchases\Services\PurchaseOrderService;
use App\Modules\Purchases\Services\PurchaseReceiptService;
use App\Modules\Purchases\Services\SupplierQualificationService;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(InventorySeeder::class);

        $unit = Unit::query()->first();
        $actor = User::query()->first();
        $supplier = InventorySupplier::query()->first();
        $items = InventoryItem::query()->where('unit_id', $unit?->id)->take(2)->get();

        if (! $unit || ! $actor || ! $supplier || $items->count() < 2) {
            return;
        }

        PurchaseOrder::withTrashed()->where('unit_id', $unit->id)->whereIn('order_number', ['PO-SEED-DRAFT', 'PO-SEED-APPROVED'])->forceDelete();

        app(SupplierQualificationService::class)->qualify($supplier, [
            'unit_id' => $unit->id,
            'status' => 'approved',
            'risk_level' => 'low',
            'qualified_at' => today(),
            'expires_at' => today()->addYear(),
            'notes' => 'Qualificação inicial gerada pelo seed de compras.',
        ], $actor);

        $orders = app(PurchaseOrderService::class);
        $approval = app(PurchaseOrderApprovalService::class);
        $receipts = app(PurchaseReceiptService::class);

        $orders->create([
            'unit_id' => $unit->id,
            'supplier_id' => $supplier->id,
            'order_number' => 'PO-SEED-DRAFT',
            'priority' => PurchaseOrderPriority::Routine->value,
            'purchase_type' => PurchaseType::StockReplenishment->value,
            'expected_delivery_date' => today()->addDays(7),
            'items' => [['item_id' => $items[0]->id, 'requested_quantity' => 10, 'unit_price' => 3.25]],
        ], $actor);

        $approved = $orders->create([
            'unit_id' => $unit->id,
            'supplier_id' => $supplier->id,
            'order_number' => 'PO-SEED-APPROVED',
            'priority' => PurchaseOrderPriority::Priority->value,
            'purchase_type' => PurchaseType::DialysisSupply->value,
            'expected_delivery_date' => today()->addDays(3),
            'items' => [['item_id' => $items[1]->id, 'requested_quantity' => 20, 'unit_price' => 4.50]],
        ], $actor);

        $orders->submit($approved, $actor);
        $approval->approve($approved->refresh(), $actor);
        $approved->refresh();

        $receipts->create($approved, [
            'document_type' => 'invoice',
            'document_number' => 'NF-SEED-001',
            'document_date' => today(),
            'items' => [[
                'purchase_order_item_id' => $approved->items()->first()->id,
                'received_quantity' => 8,
                'unit_cost' => 4.50,
                'batch_number' => 'COMPRA-SEED-001',
                'expiration_date' => today()->addMonths(8),
            ]],
        ], $actor);

        InventoryBatch::query()->where('item_id', $items[0]->id)->update(['quantity_available' => 1]);
    }
}
