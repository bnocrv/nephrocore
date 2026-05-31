<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_timeline_events')) {
            return;
        }

        Schema::create('patient_timeline_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('event_type')->index();
            $table->string('category')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('summary')->nullable();
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('severity')->nullable();
            $table->string('visibility')->index();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_important')->default(false)->index();
            $table->timestamp('event_occurred_at')->index();
            $table->timestamp('recorded_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['patient_id', 'event_occurred_at']);
            $table->index(['unit_id', 'event_occurred_at']);
            $table->index(['source_type', 'source_id']);
            $table->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_timeline_events');
    }
};
