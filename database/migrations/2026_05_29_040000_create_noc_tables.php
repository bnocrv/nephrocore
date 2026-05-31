<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nursing_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('domain')->nullable()->index();
            $table->string('class')->nullable()->index();
            $table->text('description')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('nursing_outcome_indicators', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('nursing_outcome_id')->constrained('nursing_outcomes')->cascadeOnDelete();
            $table->string('code')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('scale_min')->default(1);
            $table->integer('scale_max')->default(5);
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['nursing_outcome_id', 'active'], 'noc_indicators_outcome_active_idx');
            $table->unique(['nursing_outcome_id', 'code']);
        });

        Schema::create('patient_nursing_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $table->foreignId('nursing_diagnosis_id')->nullable()->constrained('nursing_diagnoses')->nullOnDelete();
            $table->foreignId('nursing_intervention_id')->nullable()->constrained('nursing_prescriptions')->nullOnDelete();
            $table->foreignId('nursing_outcome_id')->constrained('nursing_outcomes')->cascadeOnDelete();
            $table->string('status')->default('active')->index();
            $table->decimal('baseline_score', 5, 2)->nullable();
            $table->decimal('target_score', 5, 2)->nullable();
            $table->decimal('current_score', 5, 2)->nullable();
            $table->timestamp('started_at')->index();
            $table->date('target_date')->nullable()->index();
            $table->timestamp('achieved_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'status'], 'patient_noc_unit_status_idx');
            $table->index(['patient_id', 'status'], 'patient_noc_patient_status_idx');
        });

        Schema::create('patient_nursing_outcome_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $table->foreignId('patient_nursing_outcome_id');
            $table->foreignId('nursing_outcome_indicator_id')->nullable();
            $table->timestamp('evaluated_at')->index();
            $table->decimal('score', 5, 2);
            $table->decimal('previous_score', 5, 2)->nullable();
            $table->string('progress_status')->index();
            $table->text('evaluator_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['unit_id', 'evaluated_at'], 'pno_evals_unit_date_idx');
            $table->index(['patient_id', 'evaluated_at'], 'pno_evals_patient_date_idx');

            $table->foreign('patient_nursing_outcome_id', 'pno_evals_patient_outcome_fk')->references('id')->on('patient_nursing_outcomes')->cascadeOnDelete();
            $table->foreign('nursing_outcome_indicator_id', 'pno_evals_indicator_fk')->references('id')->on('nursing_outcome_indicators')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_nursing_outcome_evaluations');
        Schema::dropIfExists('patient_nursing_outcomes');
        Schema::dropIfExists('nursing_outcome_indicators');
        Schema::dropIfExists('nursing_outcomes');
    }
};
