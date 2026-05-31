<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('medical_appointment_schedules')) {
            Schema::create('medical_appointment_schedules', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('professional_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('name');
                $table->string('specialty')->nullable();
                $table->unsignedSmallInteger('appointment_duration_minutes')->default(30);
                $table->time('start_time');
                $table->time('end_time');
                $table->json('weekdays');
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'professional_user_id', 'active'], 'med_sched_unit_prof_idx');
            });
        }

        if (! Schema::hasTable('medical_appointments')) {
            Schema::create('medical_appointments', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('professional_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
                $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
                $table->string('appointment_number')->unique();
                $table->string('appointment_type')->index();
                $table->string('status')->index();
                $table->string('priority')->index();
                $table->timestamp('scheduled_at')->index();
                $table->timestamp('scheduled_end_at')->index();
                $table->timestamp('checked_in_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamp('no_show_at')->nullable();
                $table->string('reason')->nullable();
                $table->text('clinical_indication')->nullable();
                $table->text('notes')->nullable();
                $table->string('cancellation_reason')->nullable();
                $table->foreignId('rescheduled_from_id')->nullable()->constrained('medical_appointments')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'scheduled_at']);
                $table->index(['professional_user_id', 'scheduled_at'], 'med_appt_prof_time_idx');
            });
        }

        if (! Schema::hasTable('medical_appointment_blocks')) {
            Schema::create('medical_appointment_blocks', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('professional_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->string('reason')->nullable();
                $table->timestamp('starts_at')->index();
                $table->timestamp('ends_at')->index();
                $table->string('block_type')->index();
                $table->boolean('active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'professional_user_id', 'starts_at'], 'med_block_unit_prof_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_appointment_blocks');
        Schema::dropIfExists('medical_appointments');
        Schema::dropIfExists('medical_appointment_schedules');
    }
};
