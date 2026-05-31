<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dialysis_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scheduled_start_at')->index();
            $table->dateTime('scheduled_end_at')->nullable();
            $table->string('status')->default('scheduled')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dialysis_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dialysis_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->foreignId('responsible_professional_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('started_at')->nullable()->index();
            $table->dateTime('finished_at')->nullable();
            $table->decimal('pre_weight', 6, 2)->nullable();
            $table->decimal('post_weight', 6, 2)->nullable();
            $table->string('pre_blood_pressure')->nullable();
            $table->string('post_blood_pressure')->nullable();
            $table->string('status')->default('planned')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dialysis_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dialysis_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('occurred_at')->index();
            $table->string('severity')->default('low')->index();
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->timestamps();
        });

        Schema::create('dialysis_medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dialysis_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('administered_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('medication_name');
            $table->string('dosage')->nullable();
            $table->dateTime('administered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_medications');
        Schema::dropIfExists('dialysis_incidents');
        Schema::dropIfExists('dialysis_sessions');
        Schema::dropIfExists('dialysis_schedules');
    }
};
