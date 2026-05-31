<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('patient_diagnoses');
        Schema::dropIfExists('diagnostic_code_references');

        Schema::create('diagnostic_code_references', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code_system', 30)->index();
            $table->string('code', 30)->index();
            $table->string('short_description');
            $table->text('full_description')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('parent_code', 30)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['code_system', 'code']);
        });

        Schema::create('patient_diagnoses', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->index();
            $table->foreignId('patient_id')->index();
            $table->foreignId('medical_record_id')->nullable()->index();
            $table->foreignId('episode_id')->nullable()->index();
            $table->foreignId('soap_note_id')->nullable()->index();
            $table->foreignId('clinical_condition_id')->nullable()->index();
            $table->foreignId('diagnostic_code_reference_id')->nullable()->index();
            $table->string('code_system', 30)->nullable()->index();
            $table->string('code', 30)->nullable()->index();
            $table->string('diagnosis_name');
            $table->text('diagnosis_description')->nullable();
            $table->string('diagnosis_type', 40)->index();
            $table->string('status', 40)->index();
            $table->string('severity', 40)->nullable()->index();
            $table->string('chronicity', 40)->nullable()->index();
            $table->boolean('is_primary')->default(false)->index();
            $table->boolean('is_main_nephrology_diagnosis')->default(false)->index();
            $table->boolean('requires_follow_up')->default(false);
            $table->dateTime('follow_up_at')->nullable();
            $table->boolean('requires_alert')->default(false)->index();
            $table->date('diagnosed_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('ruled_out_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('last_reviewed_at')->nullable();
            $table->text('evidence')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->text('treatment_direction')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'patient_id']);
            $table->index(['medical_record_id', 'status']);
            $table->index(['code_system', 'code']);
            $table->index(['patient_id', 'is_primary', 'status']);
            $table->foreign('unit_id', 'pd_unit_fk')->references('id')->on('units')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('patient_id', 'pd_patient_fk')->references('id')->on('patients')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('medical_record_id', 'pd_record_fk')->references('id')->on('electronic_medical_records')->nullOnDelete();
            $table->foreign('episode_id', 'pd_episode_fk')->references('id')->on('medical_record_episodes')->nullOnDelete();
            $table->foreign('soap_note_id', 'pd_soap_fk')->references('id')->on('medical_soap_notes')->nullOnDelete();
            $table->foreign('clinical_condition_id', 'pd_condition_fk')->references('id')->on('patient_clinical_conditions')->nullOnDelete();
            $table->foreign('diagnostic_code_reference_id', 'pd_code_reference_fk')->references('id')->on('diagnostic_code_references')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_diagnoses');
        Schema::dropIfExists('diagnostic_code_references');
    }
};
