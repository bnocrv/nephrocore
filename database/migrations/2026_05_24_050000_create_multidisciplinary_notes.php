<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('multidisciplinary_notes')) {
            Schema::create('multidisciplinary_notes', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->constrained('electronic_medical_records')->cascadeOnDelete();
                $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
                $table->foreignId('medical_record_entry_id')->nullable()->constrained('medical_record_entries')->nullOnDelete();
                $table->string('note_number')->nullable();
                $table->string('discipline');
                $table->string('title')->nullable();
                $table->string('status');
                $table->string('confidentiality_level');
                $table->text('subjective_summary')->nullable();
                $table->text('objective_findings')->nullable();
                $table->text('assessment')->nullable();
                $table->text('plan')->nullable();
                $table->longText('professional_notes')->nullable();
                $table->json('structured_data')->nullable();
                $table->boolean('is_important')->default(false);
                $table->boolean('requires_follow_up')->default(false);
                $table->timestamp('follow_up_at')->nullable();
                $table->string('follow_up_reason')->nullable();
                $table->timestamp('finalized_at')->nullable();
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('correction_of_id')->nullable()->constrained('multidisciplinary_notes')->nullOnDelete();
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
                $table->index('discipline');
                $table->index('status');
                $table->index('confidentiality_level');
                $table->index('is_important');
                $table->index('requires_follow_up');
                $table->index('finalized_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('multidisciplinary_notes');
    }
};
