<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dialysis_session_indicators')) {
            Schema::create('dialysis_session_indicators', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('session_id')->unique()->constrained('hemodialysis_sessions')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('prescription_id')->nullable()->constrained('dialysis_prescriptions')->nullOnDelete();
                $table->timestamp('calculated_at')->nullable()->index();
                $table->string('calculated_by')->index();
                $table->foreignId('calculated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('data_source')->default('session')->index();

                $table->decimal('ktv_daugirdas', 5, 3)->nullable();
                $table->string('ktv_daugirdas_status')->default('not_calculated')->index();
                $table->decimal('ktv_target', 5, 3)->nullable();
                $table->decimal('ktv_urr_estimated', 5, 3)->nullable();

                $table->decimal('urr_percent', 5, 2)->nullable();
                $table->string('urr_status')->default('not_calculated')->index();

                $table->decimal('uf_prescribed_ml', 8, 2)->nullable();
                $table->decimal('uf_achieved_ml', 8, 2)->nullable();
                $table->decimal('uf_rate_ml_h', 8, 2)->nullable();
                $table->decimal('uf_achievement_percent', 5, 2)->nullable();
                $table->string('uf_status')->default('not_calculated')->index();

                $table->unsignedInteger('prescribed_duration_minutes')->nullable();
                $table->unsignedInteger('effective_duration_minutes')->nullable();
                $table->decimal('time_efficiency_percent', 5, 2)->nullable();

                $table->decimal('blood_flow_prescribed_ml_min', 6, 2)->nullable();
                $table->decimal('blood_flow_achieved_avg_ml_min', 6, 2)->nullable();
                $table->decimal('dialysate_flow_prescribed_ml_min', 6, 2)->nullable();
                $table->decimal('dialysate_flow_achieved_avg_ml_min', 6, 2)->nullable();

                $table->decimal('pre_bun_mg_dl', 7, 2)->nullable();
                $table->decimal('post_bun_mg_dl', 7, 2)->nullable();
                $table->decimal('pre_creatinine_mg_dl', 7, 2)->nullable();
                $table->decimal('post_creatinine_mg_dl', 7, 2)->nullable();
                $table->decimal('pre_weight_kg', 6, 2)->nullable();
                $table->decimal('post_weight_kg', 6, 2)->nullable();
                $table->decimal('dry_weight_kg', 6, 2)->nullable();

                $table->string('overall_adequacy_status')->default('not_calculated')->index();
                $table->decimal('adequacy_score', 5, 2)->nullable();
                $table->unsignedInteger('deviations_count')->default(0);
                $table->json('warnings')->nullable();
                $table->text('calculation_notes')->nullable();
                $table->json('formula_used')->nullable();
                $table->decimal('data_completeness_percent', 5, 2)->nullable();

                $table->timestamps();
                $table->softDeletes();
                $table->index('patient_id');
                $table->index('unit_id');
            });
        }

        if (! Schema::hasTable('patient_dialysis_trends')) {
            Schema::create('patient_dialysis_trends', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('period_type')->index();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->unsignedInteger('sessions_count')->default(0);
                $table->unsignedInteger('sessions_adequate')->default(0);
                $table->unsignedInteger('sessions_inadequate')->default(0);
                $table->unsignedInteger('sessions_borderline')->default(0);
                $table->decimal('ktv_avg', 5, 3)->nullable();
                $table->decimal('ktv_min', 5, 3)->nullable();
                $table->decimal('ktv_max', 5, 3)->nullable();
                $table->string('ktv_trend')->default('insufficient_data');
                $table->decimal('urr_avg', 5, 2)->nullable();
                $table->string('urr_trend')->default('insufficient_data');
                $table->decimal('uf_achievement_avg', 5, 2)->nullable();
                $table->decimal('adequacy_score_avg', 5, 2)->nullable();
                $table->string('adequacy_trend')->default('insufficient_data');
                $table->string('risk_level')->default('insufficient_data')->index();
                $table->boolean('clinical_alert')->default(false)->index();
                $table->string('clinical_alert_reason')->nullable();
                $table->timestamp('calculated_at')->nullable()->index();
                $table->timestamps();
                $table->unique(['patient_id', 'period_type']);
                $table->index(['unit_id', 'period_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_dialysis_trends');
        Schema::dropIfExists('dialysis_session_indicators');
    }
};
