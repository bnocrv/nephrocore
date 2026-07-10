<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_batch_trace_events')) {
            Schema::create('inventory_batch_trace_events', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('inventory_locations')->nullOnDelete();
                $table->string('event_type')->index();
                $table->string('event_status')->index();
                $table->decimal('quantity', 12, 3)->nullable();
                $table->timestamp('occurred_at')->index();
                $table->text('description')->nullable();
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['reference_type', 'reference_id']);
                $table->index(['unit_id', 'batch_id', 'event_type'], 'inv_trace_batch_type_idx');
            });
        }

        if (! Schema::hasTable('inventory_batch_recalls')) {
            Schema::create('inventory_batch_recalls', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('recall_number')->unique();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('recall_type')->index();
                $table->string('severity')->index();
                $table->string('status')->index();
                $table->foreignId('supplier_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
                $table->timestamp('issued_at')->index();
                $table->timestamp('due_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('closure_notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('inventory_batch_recall_items')) {
            Schema::create('inventory_batch_recall_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('recall_id')->constrained('inventory_batch_recalls')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->decimal('affected_quantity', 12, 3)->nullable();
                $table->decimal('located_quantity', 12, 3)->nullable();
                $table->decimal('consumed_quantity', 12, 3)->nullable();
                $table->decimal('quarantined_quantity', 12, 3)->nullable();
                $table->decimal('disposed_quantity', 12, 3)->nullable();
                $table->string('status')->index();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['recall_id', 'batch_id']);
            });
        }

        if (! Schema::hasTable('inventory_batch_trace_reports')) {
            Schema::create('inventory_batch_trace_reports', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->foreignId('item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
                $table->string('report_type')->index();
                $table->string('title');
                $table->json('filters')->nullable();
                $table->timestamp('generated_at')->index();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('file_path')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_batch_trace_reports');
        Schema::dropIfExists('inventory_batch_recall_items');
        Schema::dropIfExists('inventory_batch_recalls');
        Schema::dropIfExists('inventory_batch_trace_events');
    }
};
