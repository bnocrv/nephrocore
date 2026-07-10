<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_expiration_alerts')) {
            Schema::create('inventory_expiration_alerts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->string('alert_level')->index();
                $table->string('status')->index();
                $table->date('expiration_date')->index();
                $table->integer('days_until_expiration')->index();
                $table->decimal('quantity_available', 12, 3)->default(0);
                $table->timestamp('first_detected_at')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'batch_id', 'alert_level', 'deleted_at'], 'inv_exp_alert_unique');
            });
        }

        if (! Schema::hasTable('inventory_recall_alerts')) {
            Schema::create('inventory_recall_alerts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('recall_id')->constrained('inventory_batch_recalls')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->string('alert_level')->index();
                $table->string('status')->index();
                $table->decimal('affected_quantity', 12, 3)->nullable();
                $table->decimal('consumed_quantity', 12, 3)->nullable();
                $table->unsignedInteger('patients_impacted_count')->default(0);
                $table->unsignedInteger('sessions_impacted_count')->default(0);
                $table->timestamp('detected_at')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['recall_id', 'batch_id', 'deleted_at'], 'inv_recall_alert_unique');
            });
        }

        if (! Schema::hasTable('inventory_safety_blocks')) {
            Schema::create('inventory_safety_blocks', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->string('block_type')->index();
                $table->text('reason');
                $table->string('status')->index();
                $table->timestamp('blocked_at')->index();
                $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('released_at')->nullable();
                $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('release_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'batch_id', 'status'], 'inv_safety_block_batch_status');
            });
        }

        if (! Schema::hasTable('inventory_disposal_records')) {
            Schema::create('inventory_disposal_records', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('inventory_batches')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->decimal('quantity', 12, 3);
                $table->string('disposal_reason')->index();
                $table->string('disposal_method')->nullable();
                $table->timestamp('disposed_at')->index();
                $table->foreignId('disposed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('witnessed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->foreignId('movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_disposal_records');
        Schema::dropIfExists('inventory_safety_blocks');
        Schema::dropIfExists('inventory_recall_alerts');
        Schema::dropIfExists('inventory_expiration_alerts');
    }
};
