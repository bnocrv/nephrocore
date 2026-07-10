<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hemodialysis_shifts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['unit_id', 'code']);
            $table->index(['unit_id', 'active', 'sort_order']);
        });
        Schema::create('hemodialysis_schedule_templates', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('dialysis_prescription_id')->nullable()->constrained('dialysis_prescriptions')->nullOnDelete();
            $table->unsignedBigInteger('vascular_access_id')->nullable()->index();
            $table->string('status')->index();
            $table->string('recurrence_type')->index();
            $table->json('weekdays')->nullable();
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'status', 'valid_from']);
        });
        Schema::create('hemodialysis_schedule_slots', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('hemodialysis_schedule_templates')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('shift_id')->constrained('hemodialysis_shifts')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dialysis_rooms')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('dialysis_stations')->cascadeOnDelete();
            $table->foreignId('machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
            $table->unsignedTinyInteger('weekday')->nullable();
            $table->date('slot_date')->nullable();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('slot_type')->index();
            $table->string('status')->index();
            $table->string('priority')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'shift_id', 'weekday']);
            $table->index(['unit_id', 'slot_date', 'shift_id']);
        });
        Schema::create('hemodialysis_schedule_occurrences', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('schedule_slot_id')->nullable()->constrained('hemodialysis_schedule_slots')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('hemodialysis_schedule_templates')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('hemodialysis_session_id')->nullable()->constrained(table: 'hemodialysis_sessions', indexName: 'hd_occ_session_fk')->nullOnDelete();
            $table->foreignId('dialysis_prescription_id')->nullable()->constrained(table: 'dialysis_prescriptions', indexName: 'hd_occ_prescription_fk')->nullOnDelete();
            $table->unsignedBigInteger('vascular_access_id')->nullable()->index();
            $table->date('occurrence_date');
            $table->foreignId('shift_id')->constrained('hemodialysis_shifts')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dialysis_rooms')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('dialysis_stations')->cascadeOnDelete();
            $table->foreignId('machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
            $table->string('status')->index();
            $table->string('occurrence_type')->index();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['schedule_slot_id', 'occurrence_date'], 'hd_occurrence_slot_date_unique');
            $table->index(['unit_id', 'occurrence_date', 'shift_id'], 'hd_occurrence_board_idx');
        });
        Schema::create('hemodialysis_schedule_blocks', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('dialysis_rooms')->nullOnDelete();
            $table->foreignId('station_id')->nullable()->constrained('dialysis_stations')->nullOnDelete();
            $table->foreignId('machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('hemodialysis_shifts')->nullOnDelete();
            $table->string('block_type')->index();
            $table->string('title');
            $table->text('reason')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'starts_at', 'ends_at']);
        });
        Schema::table('hemodialysis_sessions', function (Blueprint $table): void {
            $table->foreignId('hemodialysis_schedule_occurrence_id')->nullable()->after('patient_id')->constrained(table: 'hemodialysis_schedule_occurrences', indexName: 'hd_session_occurrence_fk')->nullOnDelete();
            $table->foreignId('hemodialysis_shift_id')->nullable()->after('hemodialysis_schedule_occurrence_id')->constrained('hemodialysis_shifts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hemodialysis_sessions', fn (Blueprint $table) => $table->dropConstrainedForeignId('hemodialysis_shift_id'));
        Schema::table('hemodialysis_sessions', fn (Blueprint $table) => $table->dropConstrainedForeignId('hemodialysis_schedule_occurrence_id'));
        Schema::dropIfExists('hemodialysis_schedule_blocks');
        Schema::dropIfExists('hemodialysis_schedule_occurrences');
        Schema::dropIfExists('hemodialysis_schedule_slots');
        Schema::dropIfExists('hemodialysis_schedule_templates');
        Schema::dropIfExists('hemodialysis_shifts');
    }
};
