<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dialysis_machines')) {
            Schema::create('dialysis_machines', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('sector_id')->nullable()->constrained('dialysis_sectors')->nullOnDelete();
                $table->foreignId('room_id')->nullable()->constrained('dialysis_rooms')->nullOnDelete();
                $table->foreignId('station_id')->nullable()->constrained('dialysis_stations')->nullOnDelete();
                $table->string('code');
                $table->string('name')->nullable();
                $table->string('manufacturer');
                $table->string('model');
                $table->string('serial_number')->unique();
                $table->string('asset_tag')->nullable();
                $table->unsignedSmallInteger('manufacture_year')->nullable();
                $table->date('acquisition_date')->nullable();
                $table->date('installation_date')->nullable();
                $table->string('software_version')->nullable();
                $table->string('firmware_version')->nullable();
                $table->string('status')->index();
                $table->boolean('active')->default(true)->index();
                $table->boolean('available')->default(true)->index();
                $table->boolean('blocked')->default(false)->index();
                $table->string('block_reason')->nullable();
                $table->timestamp('last_preventive_maintenance_at')->nullable();
                $table->timestamp('next_preventive_maintenance_at')->nullable();
                $table->timestamp('last_corrective_maintenance_at')->nullable();
                $table->timestamp('last_calibration_at')->nullable();
                $table->timestamp('next_calibration_at')->nullable();
                $table->timestamp('last_disinfection_at')->nullable();
                $table->boolean('supports_tdms')->default(false);
                $table->string('integration_identifier')->nullable();
                $table->string('network_address')->nullable();
                $table->string('communication_protocol')->nullable();
                $table->text('technical_notes')->nullable();
                $table->text('operational_notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('sector_id');
                $table->index('room_id');
                $table->index('station_id');
                $table->index('code');
                $table->index(['unit_id', 'active']);
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('dialysis_machine_events')) {
            Schema::create('dialysis_machine_events', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('machine_id')->constrained('dialysis_machines')->cascadeOnDelete();
                $table->string('event_type')->index();
                $table->string('severity')->nullable()->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('vendor_name')->nullable();
                $table->string('service_order_number')->nullable();
                $table->decimal('cost', 12, 2)->nullable();
                $table->timestamp('next_due_at')->nullable()->index();
                $table->string('status')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->text('resolution_notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('machine_id');
                $table->index(['unit_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_machine_events');
        Schema::dropIfExists('dialysis_machines');
    }
};
