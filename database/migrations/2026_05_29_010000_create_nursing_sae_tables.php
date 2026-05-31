<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nursing_sae_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('status')->default('open')->index();
            $table->foreignId('opened_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'status']);
            $table->index(['patient_id', 'session_id']);
        });

        Schema::create('nursing_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sae_record_id')->unique()->constrained('nursing_sae_records')->cascadeOnDelete();
            $table->text('main_complaint')->nullable();
            $table->text('clinical_history')->nullable();
            $table->text('allergies')->nullable();
            $table->text('vascular_access_notes')->nullable();
            $table->text('functional_status')->nullable();
            $table->text('nutrition_notes')->nullable();
            $table->text('psychosocial_notes')->nullable();
            $table->text('risk_notes')->nullable();
            $table->foreignId('collected_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('collected_at')->index();
            $table->timestamps();
        });

        Schema::create('nursing_diagnoses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sae_record_id')->constrained('nursing_sae_records')->cascadeOnDelete();
            $table->string('diagnosis_code')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('related_factors')->nullable();
            $table->text('defining_characteristics')->nullable();
            $table->string('priority')->default('medium')->index();
            $table->string('status')->default('active')->index();
            $table->timestamps();
        });

        Schema::create('nursing_care_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sae_record_id')->constrained('nursing_sae_records')->cascadeOnDelete();
            $table->foreignId('diagnosis_id')->nullable()->constrained('nursing_diagnoses')->nullOnDelete();
            $table->text('goal');
            $table->text('expected_outcome');
            $table->date('target_date')->nullable()->index();
            $table->string('priority')->default('medium')->index();
            $table->string('status')->default('active')->index();
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('nursing_prescriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sae_record_id')->constrained('nursing_sae_records')->cascadeOnDelete();
            $table->foreignId('care_plan_id')->nullable()->constrained('nursing_care_plans')->nullOnDelete();
            $table->text('intervention');
            $table->string('frequency');
            $table->text('instructions')->nullable();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->nullable();
            $table->string('status')->default('active')->index();
            $table->foreignId('prescribed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('nursing_intervention_checks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->constrained('nursing_prescriptions')->cascadeOnDelete();
            $table->foreignId('checked_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('checked_at')->index();
            $table->string('status')->default('done')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('nursing_evolutions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sae_record_id')->constrained('nursing_sae_records')->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $table->string('evolution_type')->index();
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('plan')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });

        Schema::create('nursing_risk_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sae_record_id')->constrained('nursing_sae_records')->cascadeOnDelete();
            $table->string('risk_type')->index();
            $table->unsignedInteger('score')->default(0);
            $table->string('classification')->index();
            $table->json('details_json')->nullable();
            $table->foreignId('assessed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('assessed_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursing_risk_assessments');
        Schema::dropIfExists('nursing_evolutions');
        Schema::dropIfExists('nursing_intervention_checks');
        Schema::dropIfExists('nursing_prescriptions');
        Schema::dropIfExists('nursing_care_plans');
        Schema::dropIfExists('nursing_diagnoses');
        Schema::dropIfExists('nursing_histories');
        Schema::dropIfExists('nursing_sae_records');
    }
};
