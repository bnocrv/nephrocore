<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_contacts')) {
            return;
        }

        Schema::create('patient_contacts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('full_name')->index();
            $table->string('preferred_name')->nullable();
            $table->string('relationship_type')->index();
            $table->string('contact_type')->index();
            $table->string('document')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('mobile_phone', 30)->nullable();
            $table->string('whatsapp_phone', 30)->nullable();
            $table->string('zipcode')->nullable();
            $table->string('street')->nullable();
            $table->string('number')->nullable();
            $table->string('complement')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 2)->nullable();
            $table->string('country')->nullable();
            $table->boolean('is_primary')->default(false)->index();
            $table->boolean('is_emergency_contact')->default(false)->index();
            $table->boolean('is_legal_responsible')->default(false)->index();
            $table->boolean('is_financial_responsible')->default(false);
            $table->boolean('is_caregiver')->default(false);
            $table->boolean('is_authorized_companion')->default(false);
            $table->boolean('can_receive_clinical_info')->default(false);
            $table->boolean('can_receive_financial_info')->default(false);
            $table->boolean('can_pickup_documents')->default(false);
            $table->boolean('can_authorize_procedures')->default(false);
            $table->boolean('contact_allowed')->default(true);
            $table->string('preferred_contact_method')->nullable();
            $table->string('best_contact_time')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->text('sensitive_notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'patient_id']);
            $table->index(['patient_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_contacts');
    }
};
