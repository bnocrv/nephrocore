<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nursing_checklist_templates')) {
            Schema::create('nursing_checklist_templates', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->text('description')->nullable();
                $table->string('checklist_type')->index();
                $table->string('context_type')->index();
                $table->boolean('active')->default(true)->index();
                $table->boolean('requires_signature')->default(false);
                $table->integer('sort_order')->default(0);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('nursing_checklist_template_items')) {
            Schema::create('nursing_checklist_template_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('template_id')->constrained('nursing_checklist_templates')->cascadeOnDelete();
                $table->string('label');
                $table->text('description')->nullable();
                $table->string('item_type')->index();
                $table->boolean('required')->default(false);
                $table->string('expected_value')->nullable();
                $table->boolean('blocks_completion')->default(false);
                $table->boolean('generates_alert')->default(false);
                $table->integer('sort_order')->default(0);
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['template_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('nursing_checklist_runs')) {
            Schema::create('nursing_checklist_runs', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->foreignId('hemodialysis_session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
                $table->foreignId('machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
                $table->foreignId('station_id')->nullable()->constrained('dialysis_stations')->nullOnDelete();
                $table->foreignId('template_id')->constrained('nursing_checklist_templates')->restrictOnDelete();
                $table->string('status')->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('signed_at')->nullable();
                $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'status']);
                $table->index(['hemodialysis_session_id', 'status'], 'ncl_runs_session_status_idx');
            });
        }

        if (! Schema::hasTable('nursing_checklist_run_items')) {
            Schema::create('nursing_checklist_run_items', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('checklist_run_id')->constrained('nursing_checklist_runs')->cascadeOnDelete();
                $table->foreignId('template_item_id')->constrained('nursing_checklist_template_items')->restrictOnDelete();
                $table->text('value')->nullable();
                $table->boolean('checked')->default(false);
                $table->string('status')->index();
                $table->text('notes')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->index(['checklist_run_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nursing_checklist_run_items');
        Schema::dropIfExists('nursing_checklist_runs');
        Schema::dropIfExists('nursing_checklist_template_items');
        Schema::dropIfExists('nursing_checklist_templates');
    }
};
