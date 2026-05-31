<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduling_rules', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->index();
            $table->string('name');
            $table->string('code')->index();
            $table->text('description')->nullable();
            $table->string('rule_type')->index();
            $table->string('context_type')->index();
            $table->string('severity')->index();
            $table->boolean('active')->default(true)->index();
            $table->boolean('blocks_scheduling')->default(false);
            $table->json('configuration')->nullable();
            $table->integer('sort_order')->default(0)->index();
            $table->foreignId('created_by')->nullable()->index();
            $table->foreignId('updated_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['unit_id', 'code']);
        });

        Schema::create('scheduling_conflicts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->index();
            $table->string('conflict_type')->index();
            $table->string('context_type')->index();
            $table->string('severity')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->nullableMorphs('schedulable');
            $table->foreignId('patient_id')->nullable()->index();
            $table->foreignId('professional_id')->nullable()->index();
            $table->foreignId('room_id')->nullable()->index();
            $table->foreignId('station_id')->nullable()->index();
            $table->foreignId('machine_id')->nullable()->index();
            $table->dateTime('starts_at')->nullable()->index();
            $table->dateTime('ends_at')->nullable()->index();
            $table->string('status')->index();
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->index();
            $table->text('resolution_notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('scheduling_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->index();
            $table->string('suggestion_type')->index();
            $table->string('context_type')->index();
            $table->foreignId('patient_id')->nullable()->index();
            $table->foreignId('professional_id')->nullable()->index();
            $table->foreignId('room_id')->nullable()->index();
            $table->foreignId('station_id')->nullable()->index();
            $table->foreignId('machine_id')->nullable()->index();
            $table->dateTime('suggested_start_at')->index();
            $table->dateTime('suggested_end_at')->index();
            $table->integer('score')->default(0)->index();
            $table->text('reason')->nullable();
            $table->string('status')->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('scheduling_rule_executions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->index();
            $table->foreignId('rule_id')->nullable()->index();
            $table->string('context_type')->index();
            $table->json('context_payload')->nullable();
            $table->string('result_status')->index();
            $table->integer('conflicts_count')->default(0);
            $table->integer('suggestions_count')->default(0);
            $table->dateTime('executed_at')->index();
            $table->foreignId('executed_by')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduling_rule_executions');
        Schema::dropIfExists('scheduling_suggestions');
        Schema::dropIfExists('scheduling_conflicts');
        Schema::dropIfExists('scheduling_rules');
    }
};
