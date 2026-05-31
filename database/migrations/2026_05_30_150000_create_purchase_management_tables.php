<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('purchase_supplier_qualifications')) {
            Schema::create('purchase_supplier_qualifications', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('inventory_suppliers')->cascadeOnDelete();
                $table->string('status')->default('pending');
                $table->string('risk_level')->default('moderate');
                $table->date('qualified_at')->nullable();
                $table->date('expires_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->json('documents')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
                $table->index(['supplier_id', 'status', 'expires_at'], 'psq_supplier_status_exp_idx');
            });
        }

        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('inventory_suppliers')->restrictOnDelete();
                $table->string('order_number');
                $table->string('status')->default('draft');
                $table->string('priority')->default('routine');
                $table->string('purchase_type')->default('stock_replenishment');
                $table->date('requested_delivery_date')->nullable();
                $table->date('expected_delivery_date')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('cancellation_reason')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->decimal('subtotal', 14, 4)->default(0);
                $table->decimal('discount_total', 14, 4)->default(0);
                $table->decimal('tax_total', 14, 4)->default(0);
                $table->decimal('shipping_total', 14, 4)->default(0);
                $table->decimal('total', 14, 4)->default(0);
                $table->text('justification')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
                $table->unique(['unit_id', 'order_number']);
                $table->index(['unit_id', 'status', 'priority'], 'po_unit_status_priority_idx');
                $table->index(['supplier_id', 'status'], 'po_supplier_status_idx');
            });
        }

        if (! Schema::hasTable('purchase_order_items')) {
            Schema::create('purchase_order_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->string('status')->default('pending');
                $table->decimal('requested_quantity', 12, 3);
                $table->decimal('approved_quantity', 12, 3)->nullable();
                $table->decimal('received_quantity', 12, 3)->default(0);
                $table->decimal('unit_price', 14, 4)->default(0);
                $table->decimal('total_price', 14, 4)->default(0);
                $table->date('needed_by')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
                $table->index(['purchase_order_id', 'status'], 'poi_order_status_idx');
                $table->index(['item_id', 'status'], 'poi_item_status_idx');
            });
        }

        if (! Schema::hasTable('purchase_order_receipts')) {
            Schema::create('purchase_order_receipts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('inventory_suppliers')->restrictOnDelete();
                $table->string('receipt_number');
                $table->string('status')->default('draft');
                $table->timestamp('received_at')->nullable();
                $table->timestamp('posted_at')->nullable();
                $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('document_type')->nullable();
                $table->string('document_number')->nullable();
                $table->date('document_date')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
                $table->unique(['unit_id', 'receipt_number']);
                $table->index(['purchase_order_id', 'status'], 'por_order_status_idx');
            });
        }

        if (! Schema::hasTable('purchase_order_receipt_items')) {
            Schema::create('purchase_order_receipt_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('purchase_order_receipt_id')->constrained('purchase_order_receipts')->cascadeOnDelete();
                $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->string('status')->default('pending');
                $table->decimal('received_quantity', 12, 3);
                $table->decimal('accepted_quantity', 12, 3)->default(0);
                $table->decimal('rejected_quantity', 12, 3)->default(0);
                $table->decimal('unit_cost', 14, 4)->nullable();
                $table->string('batch_number')->nullable();
                $table->date('manufacture_date')->nullable();
                $table->date('expiration_date')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->softDeletes();
                $table->timestamps();
                $table->index(['purchase_order_receipt_id', 'status'], 'pori_receipt_status_idx');
                $table->index(['item_id', 'batch_id'], 'pori_item_batch_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_receipt_items');
        Schema::dropIfExists('purchase_order_receipts');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_supplier_qualifications');
    }
};
