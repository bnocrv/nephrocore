<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dialysis_sectors')) {
            Schema::create('dialysis_sectors', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->string('name');
                $table->string('code');
                $table->text('description')->nullable();
                $table->string('sector_type')->index();
                $table->boolean('active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'active']);
                $table->index('code');
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('dialysis_rooms')) {
            Schema::create('dialysis_rooms', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('sector_id')->nullable()->constrained('dialysis_sectors')->nullOnDelete();
                $table->string('name');
                $table->string('code');
                $table->text('description')->nullable();
                $table->string('room_type')->index();
                $table->string('floor')->nullable();
                $table->integer('capacity')->default(0);
                $table->string('status')->index();
                $table->boolean('active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'active']);
                $table->index('sector_id');
                $table->index('code');
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('dialysis_stations')) {
            Schema::create('dialysis_stations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('sector_id')->nullable()->constrained('dialysis_sectors')->nullOnDelete();
                $table->foreignId('room_id')->constrained('dialysis_rooms')->cascadeOnDelete();
                $table->string('name');
                $table->string('code');
                $table->unsignedInteger('station_number');
                $table->text('description')->nullable();
                $table->string('station_type')->index();
                $table->decimal('position_x', 8, 2)->nullable();
                $table->decimal('position_y', 8, 2)->nullable();
                $table->string('row_label')->nullable();
                $table->string('column_label')->nullable();
                $table->string('status')->index();
                $table->boolean('active')->default(true)->index();
                $table->boolean('available')->default(true)->index();
                $table->boolean('isolation_capable')->default(false)->index();
                $table->boolean('emergency_capable')->default(false);
                $table->boolean('has_oxygen')->default(false);
                $table->boolean('has_vacuum')->default(false);
                $table->boolean('has_water_point')->default(true);
                $table->boolean('has_power_backup')->default(false);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'active']);
                $table->index('sector_id');
                $table->index('room_id');
                $table->index('code');
                $table->index('station_number');
                $table->unique(['room_id', 'station_number']);
                $table->unique(['unit_id', 'code']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_stations');
        Schema::dropIfExists('dialysis_rooms');
        Schema::dropIfExists('dialysis_sectors');
    }
};
