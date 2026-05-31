<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_protocols', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('category')->index();
            $table->text('description')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->boolean('requires_approval')->default(true);
            $table->string('priority')->default('medium')->index();
            $table->string('version')->default('1.0');
            $table->json('recommendation_template')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category', 'active']);
        });

        Schema::create('clinical_protocol_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('protocol_id')->constrained('clinical_protocols')->cascadeOnDelete();
            $table->string('rule_type')->index();
            $table->string('metric')->nullable()->index();
            $table->string('operator');
            $table->decimal('threshold', 12, 4)->nullable();
            $table->json('parameters_json')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('clinical_protocol_executions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('protocol_id')->constrained('clinical_protocols')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('hemodialysis_sessions')->nullOnDelete();
            $table->timestamp('triggered_at')->index();
            $table->string('status')->default('pending_approval')->index();
            $table->json('execution_result')->nullable();
            $table->text('recommendation')->nullable();
            $table->json('evidence')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('justification')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['patient_id', 'status']);
            $table->index(['protocol_id', 'triggered_at']);
        });

        Schema::create('clinical_protocol_tasks', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('execution_id')->constrained('clinical_protocol_executions')->cascadeOnDelete();
            $table->string('task_type')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable()->index();
            $table->string('status')->default('open')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_protocol_tasks');
        Schema::dropIfExists('clinical_protocol_executions');
        Schema::dropIfExists('clinical_protocol_rules');
        Schema::dropIfExists('clinical_protocols');
    }
};
