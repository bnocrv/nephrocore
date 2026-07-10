<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_shift_types', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('professional_type')->nullable()->index();
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['unit_id', 'code']);
        });
        Schema::create('professional_rosters', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('name');
            $table->string('roster_type')->index();
            $table->date('starts_on')->index();
            $table->date('ends_on')->index();
            $table->string('status')->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('professional_roster_shifts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('roster_id')->constrained('professional_rosters')->cascadeOnDelete();
            $table->foreignId('shift_type_id')->nullable()->constrained('professional_shift_types')->nullOnDelete();
            $table->foreignId('professional_id')->constrained('healthcare_professionals')->cascadeOnDelete();
            $table->string('team_name')->nullable()->index();
            $table->foreignId('sector_id')->nullable()->constrained('dialysis_sectors')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('dialysis_rooms')->nullOnDelete();
            $table->string('role_name');
            $table->date('shift_date')->index();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->string('status')->default('scheduled')->index();
            $table->string('coverage_type')->default('regular')->index();
            $table->boolean('required')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['professional_id', 'starts_at', 'ends_at'], 'prof_roster_shift_conflict_idx');
            $table->index(['unit_id', 'shift_date', 'status']);
        });
        Schema::create('professional_shift_swap_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('original_shift_id')->constrained(table: 'professional_roster_shifts', indexName: 'prof_swap_original_fk')->cascadeOnDelete();
            $table->foreignId('requester_professional_id')->constrained(table: 'healthcare_professionals', indexName: 'prof_swap_requester_fk')->cascadeOnDelete();
            $table->foreignId('substitute_professional_id')->nullable()->constrained(table: 'healthcare_professionals', indexName: 'prof_swap_substitute_fk')->nullOnDelete();
            $table->foreignId('target_shift_id')->nullable()->constrained(table: 'professional_roster_shifts', indexName: 'prof_swap_target_fk')->nullOnDelete();
            $table->string('status')->default('requested')->index();
            $table->text('reason')->nullable();
            $table->text('requester_notes')->nullable();
            $table->text('approver_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('professional_shift_attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('roster_shift_id')->unique()->constrained(table: 'professional_roster_shifts', indexName: 'prof_attendance_shift_fk')->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained(table: 'healthcare_professionals', indexName: 'prof_attendance_prof_fk')->cascadeOnDelete();
            $table->string('status')->default('expected')->index();
            $table->timestamp('expected_start_at');
            $table->timestamp('expected_end_at');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->unsignedSmallInteger('delay_minutes')->nullable();
            $table->unsignedSmallInteger('worked_minutes')->nullable();
            $table->string('absence_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_shift_attendance_records');
        Schema::dropIfExists('professional_shift_swap_requests');
        Schema::dropIfExists('professional_roster_shifts');
        Schema::dropIfExists('professional_rosters');
        Schema::dropIfExists('professional_shift_types');
    }
};
