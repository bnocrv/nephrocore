<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_signature_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
            $table->string('signable_type');
            $table->unsignedBigInteger('signable_id');
            $table->string('request_number')->unique();
            $table->string('signature_type')->index();
            $table->string('status')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('signer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signer_name')->nullable();
            $table->string('signer_document')->nullable();
            $table->string('signer_email')->nullable();
            $table->string('signer_professional_license')->nullable();
            $table->timestamp('requested_at')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('signed_at')->nullable()->index();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('document_hash')->nullable();
            $table->string('signature_hash')->nullable();
            $table->string('certificate_subject')->nullable();
            $table->string('certificate_issuer')->nullable();
            $table->string('certificate_serial')->nullable();
            $table->timestamp('certificate_valid_from')->nullable();
            $table->timestamp('certificate_valid_until')->nullable();
            $table->string('signature_provider')->nullable();
            $table->string('signature_algorithm')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('unit_id');
            $table->index('patient_id');
            $table->index('medical_record_id');
            $table->index(['signable_type', 'signable_id']);
            $table->index('request_number');
        });

        Schema::create('signed_documents', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('medical_record_id')->nullable()->constrained('electronic_medical_records')->nullOnDelete();
            $table->foreignId('digital_signature_request_id')->constrained('digital_signature_requests')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('signed_name');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime_type');
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum')->index();
            $table->string('manifest_path')->nullable();
            $table->string('manifest_checksum')->nullable();
            $table->string('validation_status')->index();
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_message')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('unit_id');
            $table->index('patient_id');
            $table->index('digital_signature_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signed_documents');
        Schema::dropIfExists('digital_signature_requests');
    }
};
