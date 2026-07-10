<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiss_versions', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('code')->unique();
            $t->string('description')->nullable();
            $t->string('schema_version')->nullable();
            $t->boolean('active')->default(true)->index();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('insurance_billing_batches', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('insurance_provider_id')->constrained()->cascadeOnDelete();
            $t->foreignId('insurance_plan_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('tiss_version_id')->nullable()->constrained()->nullOnDelete();
            $t->string('batch_number')->index();
            $t->unsignedTinyInteger('competence_month');
            $t->unsignedSmallInteger('competence_year');
            $t->string('status')->index();
            $t->unsignedInteger('total_guides')->default(0);
            $t->decimal('total_amount', 14, 2)->default(0);
            $t->timestamp('generated_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('processed_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->json('metadata')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('insurance_billing_guides', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained('insurance_billing_batches')->nullOnDelete();
            $t->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $t->foreignId('insurance_provider_id')->constrained()->cascadeOnDelete();
            $t->foreignId('insurance_plan_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('authorization_id')->nullable()->index();
            $t->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
            $t->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $t->foreignId('appointment_id')->nullable()->constrained('medical_appointments')->nullOnDelete();
            $t->string('guide_number')->index();
            $t->string('provider_guide_number')->nullable();
            $t->string('operator_guide_number')->nullable();
            $t->string('guide_type')->index();
            $t->string('status')->index();
            $t->timestamp('issued_at');
            $t->timestamp('service_date')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamp('authorized_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->decimal('total_amount', 14, 2)->default(0);
            $t->decimal('approved_amount', 14, 2)->nullable();
            $t->decimal('glossed_amount', 14, 2)->nullable();
            $t->json('tiss_payload')->nullable();
            $t->json('validation_errors')->nullable();
            $t->text('clinical_indication')->nullable();
            $t->text('notes')->nullable();
            $t->text('cancellation_reason')->nullable();
            $t->json('metadata')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('insurance_billing_guide_items', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('guide_id')->constrained('insurance_billing_guides')->cascadeOnDelete();
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('procedure_code')->index();
            $t->string('procedure_name');
            $t->string('procedure_table')->nullable();
            $t->decimal('quantity', 10, 3)->default(1);
            $t->decimal('unit_amount', 14, 2)->nullable();
            $t->decimal('total_amount', 14, 2)->nullable();
            $t->timestamp('execution_date')->nullable();
            $t->foreignId('professional_id')->nullable()->constrained('healthcare_professionals')->nullOnDelete();
            $t->string('status')->index();
            $t->json('metadata')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['reference_type', 'reference_id']);
        });
        Schema::create('insurance_billing_exports', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('batch_id')->constrained('insurance_billing_batches')->cascadeOnDelete();
            $t->foreignId('tiss_version_id')->nullable()->constrained()->nullOnDelete();
            $t->string('export_number')->index();
            $t->string('export_type')->index();
            $t->string('status')->index();
            $t->string('file_path')->nullable();
            $t->string('checksum')->nullable();
            $t->timestamp('generated_at');
            $t->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('response_payload')->nullable();
            $t->text('error_message')->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('insurance_billing_glosses', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('guide_id')->nullable()->constrained('insurance_billing_guides')->nullOnDelete();
            $t->foreignId('guide_item_id')->nullable()->constrained('insurance_billing_guide_items')->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained('insurance_billing_batches')->nullOnDelete();
            $t->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $t->string('gloss_code')->nullable();
            $t->string('gloss_type')->index();
            $t->string('severity')->index();
            $t->string('status')->index();
            $t->text('reason')->nullable();
            $t->decimal('original_amount', 14, 2)->nullable();
            $t->decimal('glossed_amount', 14, 2)->nullable();
            $t->decimal('accepted_amount', 14, 2)->nullable();
            $t->timestamp('detected_at');
            $t->timestamp('resolved_at')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('metadata')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('insurance_billing_gloss_appeals', function (Blueprint $t): void {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->foreignId('gloss_id')->constrained('insurance_billing_glosses')->cascadeOnDelete();
            $t->string('appeal_number')->index();
            $t->string('status')->index();
            $t->text('appeal_reason');
            $t->decimal('requested_amount', 14, 2)->nullable();
            $t->decimal('approved_amount', 14, 2)->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('responded_at')->nullable();
            $t->text('response_notes')->nullable();
            $t->json('metadata')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['insurance_billing_gloss_appeals', 'insurance_billing_glosses', 'insurance_billing_exports', 'insurance_billing_guide_items', 'insurance_billing_guides', 'insurance_billing_batches', 'tiss_versions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
