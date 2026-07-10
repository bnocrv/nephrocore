<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nic_domains', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
        Schema::create('nic_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('domain_id')->constrained('nic_domains')->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->unique(['domain_id', 'code']);
        });
        Schema::create('nic_interventions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('domain_id')->constrained('nic_domains')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('nic_classes')->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('definition')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->string('version')->default('nephrocore-base');
            $table->string('source_reference')->nullable();
            $table->json('keywords_json')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamps();
            $table->index(['domain_id', 'class_id']);
        });
        Schema::create('nic_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intervention_id')->constrained('nic_interventions')->cascadeOnDelete();
            $table->text('description');
            $table->string('activity_type')->index();
            $table->string('default_frequency')->nullable();
            $table->string('default_shift')->nullable();
            $table->boolean('requires_check')->default(true);
            $table->boolean('active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('nanda_nic_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nanda_diagnosis_id')->constrained('nanda_diagnoses')->cascadeOnDelete();
            $table->foreignId('nic_intervention_id')->constrained('nic_interventions')->cascadeOnDelete();
            $table->string('strength')->index();
            $table->text('rationale')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->unique(['nanda_diagnosis_id', 'nic_intervention_id']);
        });
        Schema::create('nursing_prescription_nic_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nursing_prescription_id')->constrained('nursing_prescriptions')->cascadeOnDelete();
            $table->foreignId('nic_intervention_id')->constrained('nic_interventions')->cascadeOnDelete();
            $table->json('selected_activities_json')->nullable();
            $table->string('prescribed_frequency')->nullable();
            $table->string('prescribed_shift')->nullable();
            $table->foreignId('linked_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('linked_at')->index();
            $table->timestamps();
            $table->unique('nursing_prescription_id');
        });
        Schema::table('nursing_intervention_checks', function (Blueprint $table): void {
            $table->foreignId('nic_activity_id')->nullable()->after('prescription_id')->constrained('nic_activities')->nullOnDelete();
            $table->string('activity_description')->nullable()->after('nic_activity_id');
            $table->string('frequency')->nullable()->after('activity_description');
            $table->string('shift')->nullable()->after('frequency');
            $table->foreignId('assigned_to')->nullable()->after('shift')->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable()->after('assigned_to');
            $table->timestamp('performed_at')->nullable()->after('checked_at');
            $table->text('justification')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('nursing_intervention_checks', function (Blueprint $table): void {
            if (Schema::hasColumn('nursing_intervention_checks', 'nic_activity_id')) {
                $table->dropForeign(['nic_activity_id']);
            }
            if (Schema::hasColumn('nursing_intervention_checks', 'assigned_to')) {
                $table->dropForeign(['assigned_to']);
            }
            foreach (['nic_activity_id', 'activity_description', 'frequency', 'shift', 'assigned_to', 'scheduled_at', 'performed_at', 'justification'] as $column) {
                if (Schema::hasColumn('nursing_intervention_checks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        Schema::dropIfExists('nursing_prescription_nic_links');
        Schema::dropIfExists('nanda_nic_mappings');
        Schema::dropIfExists('nic_activities');
        Schema::dropIfExists('nic_interventions');
        Schema::dropIfExists('nic_classes');
        Schema::dropIfExists('nic_domains');
    }
};
