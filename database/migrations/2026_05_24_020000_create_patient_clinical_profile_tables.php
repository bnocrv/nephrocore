<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_clinical_conditions')) {
            Schema::create('patient_clinical_conditions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('condition_type')->index();
                $table->string('name');
                $table->string('cid10_code', 12)->nullable()->index();
                $table->string('cid10_description')->nullable();
                $table->string('status')->index();
                $table->string('severity')->nullable()->index();
                $table->boolean('is_chronic')->default(false)->index();
                $table->boolean('is_contagious')->default(false);
                $table->boolean('requires_isolation')->default(false)->index();
                $table->boolean('requires_alert')->default(false)->index();
                $table->date('diagnosed_at')->nullable();
                $table->date('started_at')->nullable();
                $table->date('resolved_at')->nullable();
                $table->timestamp('last_reviewed_at')->nullable();
                $table->boolean('controlled')->nullable();
                $table->boolean('under_treatment')->default(true);
                $table->text('treatment_notes')->nullable();
                $table->text('restrictions')->nullable();
                $table->text('contraindications')->nullable();
                $table->text('precautions')->nullable();
                $table->text('clinical_notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'status']);
                $table->index(['patient_id', 'status']);
            });
        }

        if (! Schema::hasTable('patient_allergies')) {
            Schema::create('patient_allergies', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('allergy_type')->index();
                $table->string('allergen')->index();
                $table->string('category')->nullable();
                $table->text('reaction_description')->nullable();
                $table->string('severity')->index();
                $table->string('risk_level')->nullable();
                $table->boolean('active')->default(true)->index();
                $table->boolean('confirmed')->default(false);
                $table->boolean('requires_alert')->default(true)->index();
                $table->date('identified_at')->nullable();
                $table->date('last_reaction_at')->nullable();
                $table->text('precautions')->nullable();
                $table->text('emergency_actions')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'active']);
                $table->index(['patient_id', 'active']);
            });
        }

        if (! Schema::hasTable('patient_risk_factors')) {
            Schema::create('patient_risk_factors', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('risk_factor_type')->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('severity')->nullable()->index();
                $table->boolean('active')->default(true)->index();
                $table->date('identified_at')->nullable();
                $table->date('resolved_at')->nullable();
                $table->text('recommendations')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'active']);
                $table->index(['patient_id', 'active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_risk_factors');
        Schema::dropIfExists('patient_allergies');
        Schema::dropIfExists('patient_clinical_conditions');
    }
};
