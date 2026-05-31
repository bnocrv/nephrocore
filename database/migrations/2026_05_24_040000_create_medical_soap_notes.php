<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('electronic_medical_records')) {
            Schema::create('electronic_medical_records', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('record_number')->nullable()->index();
                $table->string('status')->default('open')->index();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'patient_id']);
            });
        }

        if (! Schema::hasTable('medical_record_episodes')) {
            Schema::create('medical_record_episodes', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->constrained('electronic_medical_records')->cascadeOnDelete();
                $table->string('title');
                $table->string('status')->default('open')->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('medical_record_entries')) {
            Schema::create('medical_record_entries', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->constrained('electronic_medical_records')->cascadeOnDelete();
                $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
                $table->string('category')->index();
                $table->string('entry_type')->index();
                $table->string('title');
                $table->longText('content')->nullable();
                $table->string('status')->default('draft')->index();
                $table->boolean('is_signed')->default(false);
                $table->timestamp('recorded_at')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('medical_soap_notes')) {
            Schema::create('medical_soap_notes', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->constrained('electronic_medical_records')->cascadeOnDelete();
                $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
                $table->foreignId('medical_record_entry_id')->nullable()->constrained('medical_record_entries')->nullOnDelete();
                $table->string('note_number')->nullable();
                $table->string('title')->nullable();
                $table->string('status')->index();
                $table->string('confidentiality_level')->index();
                $table->longText('subjective')->nullable();
                $table->longText('objective')->nullable();
                $table->longText('assessment')->nullable();
                $table->longText('plan')->nullable();
                $table->string('main_complaint')->nullable();
                $table->text('current_illness_history')->nullable();
                $table->text('physical_exam')->nullable();
                $table->text('diagnostic_hypotheses')->nullable();
                $table->text('clinical_impression')->nullable();
                $table->text('conduct')->nullable();
                $table->text('follow_up_plan')->nullable();
                $table->boolean('is_important')->default(false)->index();
                $table->boolean('requires_follow_up')->default(false)->index();
                $table->timestamp('follow_up_at')->nullable();
                $table->boolean('has_critical_alert')->default(false);
                $table->string('critical_alert_reason')->nullable();
                $table->timestamp('finalized_at')->nullable()->index();
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('signed_at')->nullable();
                $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('correction_of_id')->nullable()->constrained('medical_soap_notes')->nullOnDelete();
                $table->timestamp('corrected_at')->nullable();
                $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('correction_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('unit_id');
                $table->index('patient_id');
                $table->index('medical_record_id');
                $table->index('episode_id');
                $table->index('medical_record_entry_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_soap_notes');
        Schema::dropIfExists('medical_record_entries');
        Schema::dropIfExists('medical_record_episodes');
        Schema::dropIfExists('electronic_medical_records');
    }
};
