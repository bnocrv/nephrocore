<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hemodialysis_sessions')) {
            Schema::create('hemodialysis_sessions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
                $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
                $table->unsignedBigInteger('vascular_access_id')->nullable()->index();
                $table->foreignId('sector_id')->nullable()->constrained('dialysis_sectors')->nullOnDelete();
                $table->foreignId('room_id')->nullable()->constrained('dialysis_rooms')->nullOnDelete();
                $table->foreignId('station_id')->nullable()->constrained('dialysis_stations')->nullOnDelete();
                $table->foreignId('machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
                $table->string('session_number')->index();
                $table->date('session_date')->index();
                $table->string('shift')->index();
                $table->string('status')->index();
                $table->string('session_type')->index();
                $table->timestamp('scheduled_start_at')->nullable();
                $table->timestamp('scheduled_end_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('prescribed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('nurse_responsible_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('technician_responsible_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('pre_weight', 6, 2)->nullable();
                $table->decimal('post_weight', 6, 2)->nullable();
                $table->decimal('dry_weight', 6, 2)->nullable();
                $table->decimal('weight_gain', 6, 2)->nullable();
                $table->decimal('target_ultrafiltration', 7, 2)->nullable();
                $table->decimal('achieved_ultrafiltration', 7, 2)->nullable();
                $table->unsignedSmallInteger('pre_systolic_bp')->nullable();
                $table->unsignedSmallInteger('pre_diastolic_bp')->nullable();
                $table->unsignedSmallInteger('pre_heart_rate')->nullable();
                $table->decimal('pre_temperature', 4, 1)->nullable();
                $table->decimal('pre_glucose', 6, 2)->nullable();
                $table->unsignedSmallInteger('post_systolic_bp')->nullable();
                $table->unsignedSmallInteger('post_diastolic_bp')->nullable();
                $table->unsignedSmallInteger('post_heart_rate')->nullable();
                $table->decimal('post_temperature', 4, 1)->nullable();
                $table->decimal('post_glucose', 6, 2)->nullable();
                $table->text('pre_session_notes')->nullable();
                $table->text('post_session_notes')->nullable();
                $table->text('nursing_notes')->nullable();
                $table->text('clinical_notes')->nullable();
                $table->string('cancellation_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->boolean('has_incident')->default(false)->index();
                $table->boolean('has_critical_event')->default(false);
                $table->boolean('requires_medical_review')->default(false)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('unit_id');
                $table->index('patient_id');
                $table->index('room_id');
                $table->index('station_id');
                $table->index('machine_id');
                $table->index(['unit_id', 'session_date', 'shift']);
            });
        }

        if (! Schema::hasTable('hemodialysis_session_measurements')) {
            Schema::create('hemodialysis_session_measurements', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('hemodialysis_session_id')->constrained(table: 'hemodialysis_sessions', indexName: 'hd_measure_session_fk')->cascadeOnDelete();
                $table->timestamp('measured_at')->index();
                $table->unsignedInteger('minutes_elapsed')->nullable();
                $table->unsignedSmallInteger('systolic_bp')->nullable();
                $table->unsignedSmallInteger('diastolic_bp')->nullable();
                $table->unsignedSmallInteger('heart_rate')->nullable();
                $table->decimal('temperature', 4, 1)->nullable();
                $table->decimal('glucose', 6, 2)->nullable();
                $table->unsignedSmallInteger('blood_flow_rate')->nullable();
                $table->unsignedSmallInteger('dialysate_flow_rate')->nullable();
                $table->integer('venous_pressure')->nullable();
                $table->integer('arterial_pressure')->nullable();
                $table->integer('transmembrane_pressure')->nullable();
                $table->decimal('conductivity', 5, 2)->nullable();
                $table->decimal('ultrafiltration_volume', 7, 2)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_critical')->default(false)->index();
                $table->string('critical_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index('hemodialysis_session_id', 'hd_measure_session_idx');
            });
        }

        if (! Schema::hasTable('hemodialysis_session_incidents')) {
            Schema::create('hemodialysis_session_incidents', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('hemodialysis_session_id')->constrained(table: 'hemodialysis_sessions', indexName: 'hd_incident_session_fk')->cascadeOnDelete();
                $table->string('incident_type')->index();
                $table->string('severity')->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->text('conduct')->nullable();
                $table->text('outcome')->nullable();
                $table->boolean('requires_medical_review')->default(false)->index();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('status')->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('hemodialysis_session_id', 'hd_incident_session_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hemodialysis_session_incidents');
        Schema::dropIfExists('hemodialysis_session_measurements');
        Schema::dropIfExists('hemodialysis_sessions');
    }
};
