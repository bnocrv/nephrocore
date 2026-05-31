<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_catalog_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code')->nullable()->index();
            $table->string('name')->index();
            $table->string('category')->index();
            $table->string('sample_type')->nullable();
            $table->string('unit_of_measure')->nullable();
            $table->string('reference_range')->nullable();
            $table->boolean('requires_fasting')->default(false);
            $table->string('default_priority')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('exam_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
            $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
            $table->foreignId('soap_note_id')->nullable()->constrained('medical_soap_notes')->nullOnDelete();
            $table->foreignId('diagnosis_id')->nullable()->constrained('patient_diagnoses')->nullOnDelete();
            $table->string('request_number')->unique();
            $table->string('status')->index();
            $table->string('priority')->index();
            $table->text('clinical_indication')->nullable();
            $table->text('justification')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('requested_at')->nullable()->index();
            $table->timestamp('collection_expected_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('resulted_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('unit_id');
            $table->index('patient_id');
            $table->index('medical_record_id');
        });

        Schema::create('exam_request_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('exam_request_id')->constrained('exam_requests')->cascadeOnDelete();
            $table->foreignId('exam_catalog_item_id')->nullable()->constrained('exam_catalog_items')->nullOnDelete();
            $table->string('exam_name');
            $table->string('exam_code')->nullable();
            $table->string('category')->nullable();
            $table->string('sample_type')->nullable();
            $table->string('status')->index();
            $table->string('priority')->nullable();
            $table->string('result_value')->nullable();
            $table->string('result_unit')->nullable();
            $table->string('reference_range')->nullable();
            $table->text('result_text')->nullable();
            $table->boolean('is_abnormal')->default(false)->index();
            $table->boolean('is_critical')->default(false)->index();
            $table->string('critical_reason')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('resulted_at')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('exam_request_id');
            $table->index('exam_catalog_item_id');
            $table->index('patient_id');
        });

        Schema::create('exam_result_attachments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('exam_request_id')->nullable()->constrained('exam_requests')->nullOnDelete();
            $table->foreignId('exam_request_item_id')->nullable()->constrained('exam_request_items')->nullOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime_type');
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum')->index();
            $table->string('attachment_type');
            $table->text('description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index('patient_id');
            $table->index('exam_request_id');
            $table->index('exam_request_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_result_attachments');
        Schema::dropIfExists('exam_request_items');
        Schema::dropIfExists('exam_requests');
        Schema::dropIfExists('exam_catalog_items');
    }
};
