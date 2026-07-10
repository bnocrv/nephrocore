<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dialysis_prescriptions')) {
            Schema::create('dialysis_prescriptions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
                $table->unsignedBigInteger('vascular_access_id')->nullable()->index();
                $table->string('prescription_number');
                $table->string('title')->nullable();
                $table->string('status')->index();
                $table->unsignedInteger('version')->default(1);
                $table->boolean('is_current')->default(false)->index();
                $table->dateTime('prescribed_at')->index();
                $table->date('valid_from')->index();
                $table->date('valid_until')->nullable()->index();
                $table->dateTime('reviewed_at')->nullable();
                $table->unsignedSmallInteger('session_duration_minutes');
                $table->unsignedTinyInteger('sessions_per_week')->nullable();
                $table->decimal('dry_weight', 8, 2)->nullable();
                $table->decimal('target_ultrafiltration', 8, 2)->nullable();
                $table->unsignedSmallInteger('blood_flow_rate')->nullable();
                $table->unsignedSmallInteger('dialysate_flow_rate')->nullable();
                $table->string('dialyzer')->nullable();
                $table->decimal('dialyzer_surface_area', 5, 2)->nullable();
                $table->string('dialyzer_membrane')->nullable();
                $table->string('bloodline_type')->nullable();
                $table->decimal('sodium', 5, 2)->nullable();
                $table->decimal('potassium', 5, 2)->nullable();
                $table->decimal('calcium', 5, 2)->nullable();
                $table->decimal('bicarbonate', 5, 2)->nullable();
                $table->decimal('magnesium', 5, 2)->nullable();
                $table->decimal('glucose', 6, 2)->nullable();
                $table->decimal('dialysate_temperature', 4, 1)->nullable();
                $table->decimal('conductivity', 5, 2)->nullable();
                $table->string('anticoagulation_type');
                $table->decimal('heparin_initial_dose', 8, 2)->nullable();
                $table->decimal('heparin_maintenance_dose', 8, 2)->nullable();
                $table->unsignedSmallInteger('heparin_stop_before_end_minutes')->nullable();
                $table->text('anticoagulation_notes')->nullable();
                $table->text('nursing_instructions')->nullable();
                $table->text('medical_instructions')->nullable();
                $table->text('restrictions')->nullable();
                $table->text('clinical_alerts')->nullable();
                $table->boolean('requires_medical_review')->default(false);
                $table->dateTime('finalized_at')->nullable();
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('cancellation_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['unit_id', 'patient_id']);
                $table->index(['medical_record_id']);
            });
        }

        if (! Schema::hasTable('hemodialysis_session_prescriptions')) {
            Schema::create('hemodialysis_session_prescriptions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->foreignId('hemodialysis_session_id')->constrained(table: 'hemodialysis_sessions', indexName: 'hd_sess_presc_session_fk')->cascadeOnDelete();
                $table->foreignId('dialysis_prescription_id')->constrained(table: 'dialysis_prescriptions', indexName: 'hd_sess_presc_presc_fk')->cascadeOnDelete();
                $table->dateTime('applied_at');
                $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->index();
                $table->json('prescription_snapshot');
                $table->boolean('has_overrides')->default(false);
                $table->text('override_reason')->nullable();
                $table->json('override_data')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hemodialysis_session_id'], 'hd_sess_presc_session_idx');
                $table->index(['dialysis_prescription_id'], 'hd_sess_presc_presc_idx');
                $table->index(['patient_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hemodialysis_session_prescriptions');
        Schema::dropIfExists('dialysis_prescriptions');
    }
};
