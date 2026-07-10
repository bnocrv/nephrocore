<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sus_competencies', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->string('reference')->index();
            $table->string('status')->index();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['unit_id', 'month', 'year']);
        });
        Schema::create('sus_apacs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained('sus_competencies')->cascadeOnDelete();
            $table->string('apac_number')->nullable()->index();
            $table->string('authorization_number')->nullable()->index();
            $table->string('procedure_code')->index();
            $table->string('procedure_name');
            $table->string('status')->index();
            $table->date('start_date')->index();
            $table->date('end_date')->nullable()->index();
            $table->unsignedInteger('approved_sessions')->nullable();
            $table->unsignedInteger('performed_sessions')->default(0);
            $table->foreignId('physician_id')->nullable()->constrained('healthcare_professionals')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['patient_id', 'status', 'start_date', 'end_date']);
        });
        Schema::create('sus_apac_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('apac_id')->constrained('sus_apacs')->cascadeOnDelete();
            $table->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $table->timestamp('performed_at')->index();
            $table->string('procedure_code')->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('status')->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['apac_id', 'hemodialysis_session_id'], 'sus_apac_session_unique');
        });
        Schema::create('sus_bpas', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained('sus_competencies')->cascadeOnDelete();
            $table->string('bpa_number')->nullable()->index();
            $table->string('status')->index();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('exported_at')->nullable();
            $table->foreignId('exported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sus_bpa_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('bpa_id')->constrained('sus_bpas')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('procedure_code')->index();
            $table->string('procedure_name');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('amount', 14, 2)->nullable();
            $table->timestamp('performed_at')->nullable()->index();
            $table->foreignId('professional_id')->nullable()->constrained('healthcare_professionals')->nullOnDelete();
            $table->string('status')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sus_billings', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('competency_id')->constrained('sus_competencies')->cascadeOnDelete();
            $table->string('billing_type')->index();
            $table->string('status')->index();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->unsignedInteger('total_items')->default(0);
            $table->timestamp('exported_at')->nullable();
            $table->foreignId('exported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sus_billing_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('billing_id')->constrained('sus_billings')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('procedure_code')->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('status')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['reference_type', 'reference_id']);
        });
        Schema::create('sus_glosses', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('billing_item_id')->nullable()->constrained('sus_billing_items')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('gloss_type')->index();
            $table->string('severity')->index();
            $table->text('reason')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->timestamp('detected_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sus_glosses');
        Schema::dropIfExists('sus_billing_items');
        Schema::dropIfExists('sus_billings');
        Schema::dropIfExists('sus_bpa_items');
        Schema::dropIfExists('sus_bpas');
        Schema::dropIfExists('sus_apac_items');
        Schema::dropIfExists('sus_apacs');
        Schema::dropIfExists('sus_competencies');
    }
};
