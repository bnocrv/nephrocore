<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_report_runs', fn (Blueprint $table) => $table->index(['unit_id', 'status', 'generated_at'], 'fin_report_run_unit_status_idx'));
        Schema::table('financial_kpi_snapshots', fn (Blueprint $table) => $table->index(['unit_id', 'kpi_code', 'reference_date'], 'fin_kpi_unit_code_date_idx'));
        Schema::table('patient_consumptions', fn (Blueprint $table) => $table->index(['unit_id', 'status', 'occurred_at'], 'patient_consumption_unit_status_idx'));
        Schema::table('insurance_billing_batches', fn (Blueprint $table) => $table->index(['unit_id', 'competence_year', 'competence_month'], 'tiss_batch_unit_competence_idx'));
    }

    public function down(): void
    {
        Schema::table('insurance_billing_batches', fn (Blueprint $table) => $table->dropIndex('tiss_batch_unit_competence_idx'));
        Schema::table('patient_consumptions', fn (Blueprint $table) => $table->dropIndex('patient_consumption_unit_status_idx'));
        Schema::table('financial_kpi_snapshots', fn (Blueprint $table) => $table->dropIndex('fin_kpi_unit_code_date_idx'));
        Schema::table('financial_report_runs', fn (Blueprint $table) => $table->dropIndex('fin_report_run_unit_status_idx'));
    }
};
