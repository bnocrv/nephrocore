<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('healthcare_professionals', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('full_name');
            $table->string('social_name')->nullable();
            $table->string('document', 30)->nullable()->index();
            $table->date('birth_date')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('mobile_phone', 30)->nullable();
            $table->string('professional_type')->index();
            $table->string('professional_status')->default('active')->index();
            $table->string('primary_council')->nullable()->index();
            $table->string('council_number')->nullable();
            $table->string('council_state', 2)->nullable();
            $table->string('cbo_code')->nullable();
            $table->string('main_specialty')->nullable();
            $table->date('hire_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('professional_specialties', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('professional_id')->constrained('healthcare_professionals')->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('specialty_type')->index();
            $table->boolean('recognized')->default(false);
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['professional_id', 'active']);
        });

        Schema::create('professional_unit_assignments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained('healthcare_professionals')->cascadeOnDelete();
            $table->string('role_name');
            $table->string('assignment_type')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable()->index();
            $table->boolean('active')->default(true)->index();
            $table->boolean('can_attend_patients')->default(false);
            $table->boolean('can_prescribe')->default(false);
            $table->boolean('can_sign_records')->default(false);
            $table->boolean('can_manage_hd_sessions')->default(false);
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'professional_id', 'active'], 'prof_assignment_unit_active_idx');
        });

        Schema::create('professional_team_members', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('team_name')->index();
            $table->foreignId('professional_id')->constrained('healthcare_professionals')->cascadeOnDelete();
            $table->string('team_role')->index();
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'team_name', 'active']);
        });

        foreach (['medical_appointment_schedules', 'medical_appointments', 'medical_appointment_blocks'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'professional_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreignId('professional_id')->nullable()->after('professional_user_id')->constrained('healthcare_professionals')->nullOnDelete();
                });
            }
        }

        if (Schema::hasTable('hemodialysis_sessions')) {
            Schema::table('hemodialysis_sessions', function (Blueprint $table): void {
                $table->foreignId('physician_professional_id')->nullable()->after('technician_responsible_id')->constrained('healthcare_professionals')->nullOnDelete();
                $table->foreignId('nurse_professional_id')->nullable()->after('physician_professional_id')->constrained('healthcare_professionals')->nullOnDelete();
                $table->foreignId('technician_professional_id')->nullable()->after('nurse_professional_id')->constrained('healthcare_professionals')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hemodialysis_sessions')) {
            Schema::table('hemodialysis_sessions', fn (Blueprint $table) => $table->dropConstrainedForeignId('technician_professional_id'));
            Schema::table('hemodialysis_sessions', fn (Blueprint $table) => $table->dropConstrainedForeignId('nurse_professional_id'));
            Schema::table('hemodialysis_sessions', fn (Blueprint $table) => $table->dropConstrainedForeignId('physician_professional_id'));
        }
        foreach (['medical_appointment_blocks', 'medical_appointments', 'medical_appointment_schedules'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'professional_id')) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropConstrainedForeignId('professional_id'));
            }
        }
        Schema::dropIfExists('professional_team_members');
        Schema::dropIfExists('professional_unit_assignments');
        Schema::dropIfExists('professional_specialties');
        Schema::dropIfExists('healthcare_professionals');
    }
};
