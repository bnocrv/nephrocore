<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hemodialysis_session_measurements')) {
            Schema::table('hemodialysis_session_measurements', function (Blueprint $table): void {
                if (! Schema::hasColumn('hemodialysis_session_measurements', 'source')) {
                    $table->string('source')->nullable()->index();
                    $table->string('source_identifier')->nullable();
                    $table->foreignId('machine_id')->nullable()->constrained(table: 'dialysis_machines', indexName: 'hd_measure_machine_fk')->nullOnDelete();
                    $table->foreignId('station_id')->nullable()->constrained(table: 'dialysis_stations', indexName: 'hd_measure_station_fk')->nullOnDelete();
                    $table->string('alarm_level')->nullable()->index();
                    $table->string('alarm_code')->nullable();
                    $table->string('alarm_message')->nullable();
                    $table->boolean('is_machine_generated')->default(false)->index();
                    $table->boolean('is_manually_entered')->default(true);
                    $table->boolean('prescription_deviation')->default(false)->index();
                    $table->string('deviation_reason')->nullable();
                    $table->timestamp('reviewed_at')->nullable()->index();
                    $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('hemodialysis_monitoring_alerts')) {
            Schema::create('hemodialysis_monitoring_alerts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->foreignId('hemodialysis_session_id')->constrained(table: 'hemodialysis_sessions', indexName: 'hd_alert_session_fk')->cascadeOnDelete();
                $table->foreignId('machine_id')->nullable()->constrained(table: 'dialysis_machines', indexName: 'hd_alert_machine_fk')->nullOnDelete();
                $table->foreignId('station_id')->nullable()->constrained(table: 'dialysis_stations', indexName: 'hd_alert_station_fk')->nullOnDelete();
                $table->foreignId('measurement_id')->nullable()->constrained(table: 'hemodialysis_session_measurements', indexName: 'hd_alert_measure_fk')->nullOnDelete();
                $table->string('alert_type')->index();
                $table->string('alert_level')->index();
                $table->string('title');
                $table->text('message')->nullable();
                $table->string('code')->nullable();
                $table->string('source')->index();
                $table->json('source_payload')->nullable();
                $table->timestamp('triggered_at')->index();
                $table->timestamp('acknowledged_at')->nullable();
                $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->index();
                $table->boolean('requires_action')->default(false)->index();
                $table->text('action_taken')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('hemodialysis_session_live_snapshots')) {
            Schema::create('hemodialysis_session_live_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
                $table->foreignId('hemodialysis_session_id')->constrained(table: 'hemodialysis_sessions', indexName: 'hd_live_session_fk')->cascadeOnDelete();
                $table->foreignId('machine_id')->nullable()->constrained(table: 'dialysis_machines', indexName: 'hd_live_machine_fk')->nullOnDelete();
                $table->foreignId('station_id')->nullable()->constrained(table: 'dialysis_stations', indexName: 'hd_live_station_fk')->nullOnDelete();
                $table->timestamp('snapshot_at')->index();
                $table->string('status')->index();
                $table->unsignedInteger('elapsed_minutes')->nullable();
                $table->unsignedInteger('remaining_minutes')->nullable();
                $table->unsignedSmallInteger('systolic_bp')->nullable();
                $table->unsignedSmallInteger('diastolic_bp')->nullable();
                $table->unsignedSmallInteger('heart_rate')->nullable();
                $table->decimal('temperature', 4, 1)->nullable();
                $table->decimal('glucose', 6, 2)->nullable();
                $table->unsignedSmallInteger('blood_flow_rate')->nullable();
                $table->unsignedSmallInteger('dialysate_flow_rate')->nullable();
                $table->integer('venous_pressure')->nullable();
                $table->integer('arterial_pressure')->nullable();
                $table->integer('transmembrane_pressure')->nullable();
                $table->decimal('conductivity', 5, 2)->nullable();
                $table->decimal('ultrafiltration_volume', 8, 2)->nullable();
                $table->decimal('ultrafiltration_rate', 8, 2)->nullable();
                $table->unsignedInteger('active_alerts_count')->default(0);
                $table->unsignedInteger('critical_alerts_count')->default(0)->index();
                $table->timestamp('last_alert_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['hemodialysis_session_id', 'snapshot_at'], 'hd_live_session_snapshot_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hemodialysis_session_live_snapshots');
        Schema::dropIfExists('hemodialysis_monitoring_alerts');
    }
};
