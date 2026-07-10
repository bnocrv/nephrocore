<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('medications')) {
            Schema::create('medications', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name')->index();
                $table->string('generic_name')->nullable()->index();
                $table->string('commercial_name')->nullable();
                $table->string('active_ingredient')->nullable()->index();
                $table->string('code')->nullable();
                $table->string('therapeutic_class')->nullable()->index();
                $table->string('pharmaceutical_form')->nullable();
                $table->string('concentration')->nullable();
                $table->string('unit_of_measure')->nullable();
                $table->boolean('is_controlled')->default(false);
                $table->boolean('requires_prescription')->default(true);
                $table->boolean('high_alert')->default(false)->index();
                $table->boolean('active')->default(true)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            Schema::table('medications', function (Blueprint $table): void {
                foreach (['uuid' => fn () => $table->uuid('uuid')->nullable()->unique()->after('id'), 'unit_id' => fn () => $table->foreignId('unit_id')->nullable()->after('uuid')->constrained('units')->nullOnDelete(), 'generic_name' => fn () => $table->string('generic_name')->nullable()->index()->after('name'), 'commercial_name' => fn () => $table->string('commercial_name')->nullable()->after('generic_name'), 'code' => fn () => $table->string('code')->nullable()->after('active_ingredient'), 'therapeutic_class' => fn () => $table->string('therapeutic_class')->nullable()->index()->after('code'), 'pharmaceutical_form' => fn () => $table->string('pharmaceutical_form')->nullable()->after('therapeutic_class'), 'concentration' => fn () => $table->string('concentration')->nullable()->after('pharmaceutical_form'), 'is_controlled' => fn () => $table->boolean('is_controlled')->default(false)->after('unit_of_measure'), 'requires_prescription' => fn () => $table->boolean('requires_prescription')->default(true)->after('is_controlled'), 'high_alert' => fn () => $table->boolean('high_alert')->default(false)->index()->after('requires_prescription'), 'active' => fn () => $table->boolean('active')->default(true)->index()->after('high_alert'), 'metadata' => fn () => $table->json('metadata')->nullable()->after('active'), 'created_by' => fn () => $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(), 'updated_by' => fn () => $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()] as $column => $callback) {
                    if (! Schema::hasColumn('medications', $column)) {
                        $callback();
                    }
                }
            });
        }

        if (! Schema::hasTable('medical_prescriptions')) {
            Schema::create('medical_prescriptions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('medical_record_id')->constrained('electronic_medical_records')->cascadeOnDelete();
                $table->foreignId('episode_id')->nullable()->constrained('medical_record_episodes')->nullOnDelete();
                $table->foreignId('medical_record_entry_id')->nullable()->constrained('medical_record_entries')->nullOnDelete();
                $table->string('prescription_number')->index();
                $table->string('title')->nullable();
                $table->string('status')->index();
                $table->string('prescription_type')->index();
                $table->timestamp('prescribed_at')->index();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_important')->default(false);
                $table->boolean('has_alert')->default(false);
                $table->text('alert_summary')->nullable();
                $table->timestamp('finalized_at')->nullable()->index();
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('signed_at')->nullable();
                $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('suspended_at')->nullable();
                $table->foreignId('suspended_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('general_instructions')->nullable();
                $table->text('clinical_notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'patient_id']);
                $table->index('medical_record_id');
                $table->index('episode_id');
            });
        }

        if (! Schema::hasTable('medical_prescription_items')) {
            Schema::create('medical_prescription_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('prescription_id')->constrained('medical_prescriptions')->cascadeOnDelete();
                $table->string('medication_name')->index();
                $table->string('generic_name')->nullable();
                $table->string('therapeutic_class')->nullable();
                $table->string('dosage');
                $table->string('dosage_unit');
                $table->string('route')->index();
                $table->string('frequency')->index();
                $table->string('administration_schedule')->nullable();
                $table->unsignedInteger('duration_value')->nullable();
                $table->string('duration_unit')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('status')->index();
                $table->timestamp('suspended_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->boolean('has_interaction_alert')->default(false);
                $table->boolean('has_allergy_alert')->default(false);
                $table->boolean('has_dosage_alert')->default(false);
                $table->text('alert_summary')->nullable();
                $table->text('instructions')->nullable();
                $table->text('nursing_instructions')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['prescription_id']);
                $table->index('patient_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_prescription_items');
        Schema::dropIfExists('medical_prescriptions');
    }
};
