<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nanda_domains', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('nanda_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('domain_id')->constrained('nanda_domains')->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->unique(['domain_id', 'code']);
        });

        Schema::create('nanda_diagnoses', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('domain_id')->constrained('nanda_domains')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('nanda_classes')->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('definition')->nullable();
            $table->string('diagnostic_type')->index();
            $table->boolean('active')->default(true)->index();
            $table->string('version')->default('nephrocore-base');
            $table->string('source_reference')->nullable();
            $table->json('keywords_json')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamps();
            $table->index(['domain_id', 'class_id']);
        });

        Schema::create('nanda_diagnosis_indicators', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('diagnosis_id')->constrained('nanda_diagnoses')->cascadeOnDelete();
            $table->string('indicator_type')->index();
            $table->text('description');
            $table->unsignedInteger('weight')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('nursing_diagnosis_nanda_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nursing_diagnosis_id')->constrained('nursing_diagnoses')->cascadeOnDelete();
            $table->foreignId('nanda_diagnosis_id')->constrained('nanda_diagnoses')->cascadeOnDelete();
            $table->json('selected_indicators_json')->nullable();
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->foreignId('linked_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('linked_at')->index();
            $table->timestamps();
            $table->unique('nursing_diagnosis_id');
        });

        Schema::table('nursing_diagnoses', function (Blueprint $table): void {
            $table->foreignId('nanda_diagnosis_id')->nullable()->after('sae_record_id')->constrained('nanda_diagnoses')->nullOnDelete();
            $table->string('nanda_code')->nullable()->after('diagnosis_code');
            $table->string('nanda_title')->nullable()->after('nanda_code');
            $table->string('diagnostic_type')->nullable()->after('nanda_title');
            $table->json('selected_nanda_indicators_json')->nullable()->after('diagnostic_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursing_diagnosis_nanda_links');

        Schema::table('nursing_diagnoses', function (Blueprint $table): void {
            if (Schema::hasColumn('nursing_diagnoses', 'nanda_diagnosis_id')) {
                $table->dropForeign(['nanda_diagnosis_id']);
                $table->dropColumn('nanda_diagnosis_id');
            }

            foreach (['nanda_code', 'nanda_title', 'diagnostic_type', 'selected_nanda_indicators_json'] as $column) {
                $table->dropColumn($column);
            }
        });

        Schema::dropIfExists('nanda_diagnosis_indicators');
        Schema::dropIfExists('nanda_diagnoses');
        Schema::dropIfExists('nanda_classes');
        Schema::dropIfExists('nanda_domains');
    }
};
