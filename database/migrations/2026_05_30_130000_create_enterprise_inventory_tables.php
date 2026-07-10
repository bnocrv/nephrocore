<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_categories')) {
            Schema::create('inventory_categories', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->text('description')->nullable();
                $table->foreignId('parent_id')->nullable()->constrained('inventory_categories')->nullOnDelete();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('inventory_suppliers')) {
            Schema::create('inventory_suppliers', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('legal_name');
                $table->string('trade_name')->nullable();
                $table->string('document')->nullable()->index();
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('contact_person')->nullable();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('inventory_categories')->nullOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->text('description')->nullable();
                $table->string('item_type')->index();
                $table->string('unit_of_measure')->index();
                $table->boolean('controlled')->default(false)->index();
                $table->boolean('medication')->default(false)->index();
                $table->boolean('dialysis_supply')->default(false)->index();
                $table->boolean('requires_batch')->default(true);
                $table->boolean('requires_expiration')->default(true);
                $table->decimal('minimum_stock', 12, 3)->nullable();
                $table->decimal('maximum_stock', 12, 3)->nullable();
                $table->decimal('reorder_point', 12, 3)->nullable();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('inventory_locations')) {
            Schema::create('inventory_locations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->string('location_type')->index();
                $table->foreignId('sector_id')->nullable()->constrained('dialysis_sectors')->nullOnDelete();
                $table->foreignId('room_id')->nullable()->constrained('dialysis_rooms')->nullOnDelete();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('inventory_batches')) {
            Schema::create('inventory_batches', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('inventory_locations')->nullOnDelete();
                $table->string('batch_number');
                $table->date('manufacture_date')->nullable();
                $table->date('expiration_date')->nullable()->index();
                $table->decimal('quantity_available', 12, 3)->default(0);
                $table->decimal('quantity_reserved', 12, 3)->default(0);
                $table->decimal('unit_cost', 12, 4)->nullable();
                $table->string('status')->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'item_id', 'batch_number', 'location_id'], 'inventory_batch_unique_location');
            });
        }

        if (! Schema::hasTable('inventory_movements')) {
            Schema::create('inventory_movements', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('inventory_locations')->nullOnDelete();
                $table->foreignId('target_location_id')->nullable()->constrained('inventory_locations')->nullOnDelete();
                $table->string('movement_type')->index();
                $table->decimal('quantity', 12, 3);
                $table->decimal('unit_cost', 12, 4)->nullable();
                $table->decimal('total_cost', 14, 4)->nullable();
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['reference_type', 'reference_id']);
                $table->index(['unit_id', 'item_id', 'movement_type']);
            });
        }

        if (! Schema::hasTable('inventory_transfer_requests')) {
            Schema::create('inventory_transfer_requests', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->foreignId('from_location_id')->constrained('inventory_locations')->restrictOnDelete();
                $table->foreignId('to_location_id')->constrained('inventory_locations')->restrictOnDelete();
                $table->decimal('requested_quantity', 12, 3);
                $table->decimal('approved_quantity', 12, 3)->nullable();
                $table->string('status')->index();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('requested_at')->index();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('inventory_counts')) {
            Schema::create('inventory_counts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('inventory_locations')->nullOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->decimal('expected_quantity', 12, 3);
                $table->decimal('counted_quantity', 12, 3);
                $table->decimal('difference', 12, 3);
                $table->string('status')->index();
                $table->timestamp('counted_at')->index();
                $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('adjustment_movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_counts');
        Schema::dropIfExists('inventory_transfer_requests');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_locations');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_suppliers');
        Schema::dropIfExists('inventory_categories');
    }
};
