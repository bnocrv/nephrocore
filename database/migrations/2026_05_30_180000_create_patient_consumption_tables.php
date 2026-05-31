<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_consumptions')) {
            Schema::create('patient_consumptions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
                $table->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
                $table->foreignId('prescription_id')->nullable()->constrained('medical_prescriptions')->nullOnDelete();
                $table->string('procedure_type')->nullable()->index();
                $table->string('consumption_context')->index();
                $table->string('status')->index();
                $table->timestamp('occurred_at')->index();
                $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'patient_id', 'occurred_at']);
                $table->index(['hemodialysis_session_id', 'status']);
            });
        }

        if (! Schema::hasTable('patient_consumption_items')) {
            Schema::create('patient_consumption_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_consumption_id')->constrained('patient_consumptions')->cascadeOnDelete();
                $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->foreignId('prescription_item_id')->nullable()->constrained('medical_prescription_items')->nullOnDelete();
                $table->decimal('quantity', 12, 3);
                $table->string('unit_of_measure')->index();
                $table->string('item_type')->index();
                $table->string('consumption_type')->index();
                $table->string('status')->index();
                $table->decimal('unit_cost', 12, 4)->nullable();
                $table->decimal('total_cost', 14, 4)->nullable();
                $table->decimal('returned_quantity', 12, 3)->default(0);
                $table->decimal('wasted_quantity', 12, 3)->default(0);
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
                $table->foreignId('return_movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
                $table->foreignId('waste_movement_id')->nullable()->constrained('inventory_movements')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'inventory_item_id', 'status']);
                $table->index(['batch_id', 'status']);
            });
        }

        if (! Schema::hasTable('patient_consumption_protocols')) {
            Schema::create('patient_consumption_protocols', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->string('protocol_type')->index();
                $table->boolean('active')->default(true)->index();
                $table->text('description')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('patient_consumption_protocol_items')) {
            Schema::create('patient_consumption_protocol_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('protocol_id')->constrained('patient_consumption_protocols')->cascadeOnDelete();
                $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->decimal('default_quantity', 12, 3);
                $table->string('unit_of_measure');
                $table->boolean('required')->default(true);
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_consumption_protocol_items');
        Schema::dropIfExists('patient_consumption_protocols');
        Schema::dropIfExists('patient_consumption_items');
        Schema::dropIfExists('patient_consumptions');
    }
};
