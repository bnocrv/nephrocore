<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_prescription_reviews')) {
            Schema::create('pharmacy_prescription_reviews', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('prescription_id')->constrained('medical_prescriptions')->cascadeOnDelete();
                $table->string('status')->default('pending');
                $table->string('risk_level')->default('low');
                $table->timestamp('reviewed_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('clinical_notes')->nullable();
                $table->text('pharmacist_notes')->nullable();
                $table->boolean('has_allergy_alert')->default(false);
                $table->boolean('has_interaction_alert')->default(false);
                $table->boolean('has_dosage_alert')->default(false);
                $table->boolean('approved_for_dispensation')->default(false);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'status', 'risk_level'], 'phr_unit_status_risk_idx');
                $table->unique(['prescription_id'], 'phr_prescription_unique');
            });
        }

        if (! Schema::hasTable('pharmacy_dispensations')) {
            Schema::create('pharmacy_dispensations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('prescription_id')->nullable()->constrained('medical_prescriptions')->nullOnDelete();
                $table->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
                $table->string('dispensation_number');
                $table->string('status')->default('requested');
                $table->string('dispensation_type')->default('prescription');
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('dispensed_at')->nullable();
                $table->foreignId('dispensed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('delivered_at')->nullable();
                $table->string('delivered_to')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'dispensation_number'], 'phd_unit_number_unique');
                $table->index(['unit_id', 'status', 'dispensation_type'], 'phd_unit_status_type_idx');
            });
        }

        if (! Schema::hasTable('pharmacy_dispensation_items')) {
            Schema::create('pharmacy_dispensation_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('dispensation_id')->constrained('pharmacy_dispensations')->cascadeOnDelete();
                $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
                $table->foreignId('prescribed_item_id')->nullable()->constrained('medical_prescription_items')->nullOnDelete();
                $table->decimal('quantity', 12, 3);
                $table->string('unit_of_measure')->nullable();
                $table->string('status')->default('pending');
                $table->decimal('returned_quantity', 12, 3)->default(0);
                $table->decimal('wasted_quantity', 12, 3)->default(0);
                $table->decimal('administered_quantity', 12, 3)->default(0);
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['dispensation_id', 'status'], 'phdi_disp_status_idx');
                $table->index(['inventory_item_id', 'batch_id'], 'phdi_item_batch_idx');
            });
        }

        if (! Schema::hasTable('pharmacy_interventions')) {
            Schema::create('pharmacy_interventions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('prescription_id')->nullable()->constrained('medical_prescriptions')->nullOnDelete();
                $table->foreignId('prescription_item_id')->nullable()->constrained('medical_prescription_items')->nullOnDelete();
                $table->foreignId('review_id')->nullable()->constrained('pharmacy_prescription_reviews')->nullOnDelete();
                $table->string('intervention_type');
                $table->string('severity')->default('moderate');
                $table->string('status')->default('open');
                $table->string('title');
                $table->text('description')->nullable();
                $table->text('recommendation')->nullable();
                $table->text('outcome')->nullable();
                $table->boolean('accepted')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'status', 'severity'], 'phi_unit_status_severity_idx');
            });
        }

        if (! Schema::hasTable('pharmacy_medication_reconciliations')) {
            Schema::create('pharmacy_medication_reconciliations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
                $table->string('status')->default('draft');
                $table->string('source')->default('patient_report');
                $table->timestamp('reconciled_at')->nullable();
                $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('home_medications')->nullable();
                $table->text('current_medications')->nullable();
                $table->text('discrepancies')->nullable();
                $table->text('actions_taken')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'status', 'source'], 'phmr_unit_status_source_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_medication_reconciliations');
        Schema::dropIfExists('pharmacy_interventions');
        Schema::dropIfExists('pharmacy_dispensation_items');
        Schema::dropIfExists('pharmacy_dispensations');
        Schema::dropIfExists('pharmacy_prescription_reviews');
    }
};
