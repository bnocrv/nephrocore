<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_report_templates', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('name');
            $table->string('code')->index();
            $table->text('description')->nullable();
            $table->string('report_type')->index();
            $table->boolean('active')->default(true)->index();
            $table->json('default_filters')->nullable();
            $table->json('visible_to_roles')->nullable();
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['unit_id', 'code']);
        });
        Schema::create('financial_report_runs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('financial_report_templates')->nullOnDelete();
            $table->string('report_type')->index();
            $table->string('title');
            $table->json('filters')->nullable();
            $table->string('status')->index();
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_path')->nullable();
            $table->string('file_format')->nullable();
            $table->string('checksum')->nullable();
            $table->json('summary_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('financial_kpi_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->date('reference_date')->index();
            $table->unsignedTinyInteger('reference_month')->nullable()->index();
            $table->unsignedSmallInteger('reference_year')->nullable()->index();
            $table->string('kpi_code')->index();
            $table->string('kpi_name');
            $table->string('kpi_group')->index();
            $table->decimal('value', 16, 4)->default(0);
            $table->decimal('previous_value', 16, 4)->nullable();
            $table->decimal('variation_percent', 12, 4)->nullable();
            $table->decimal('target_value', 16, 4)->nullable();
            $table->string('status')->index();
            $table->json('metadata')->nullable();
            $table->timestamp('generated_at');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('unit_id');
            $table->unique(['unit_id', 'reference_date', 'kpi_code'], 'financial_kpi_snapshot_unique');
        });
        Schema::create('financial_strategic_indicators', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('code')->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('indicator_group')->index();
            $table->string('calculation_type');
            $table->decimal('target_value', 16, 4)->nullable();
            $table->decimal('warning_threshold', 16, 4)->nullable();
            $table->decimal('critical_threshold', 16, 4)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['unit_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_strategic_indicators');
        Schema::dropIfExists('financial_kpi_snapshots');
        Schema::dropIfExists('financial_report_runs');
        Schema::dropIfExists('financial_report_templates');
    }
};
