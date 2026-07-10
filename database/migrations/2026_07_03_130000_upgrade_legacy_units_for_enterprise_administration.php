<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('units')) {
            return;
        }

        Schema::table('units', function (Blueprint $table): void {
            if (! Schema::hasColumn('units', 'uuid')) {
                $table->uuid('uuid')->nullable()->after('id')->unique();
            }

            if (! Schema::hasColumn('units', 'organization_id')) {
                $table->foreignId('organization_id')->nullable()->after('uuid')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('units', 'clinic_id')) {
                $table->foreignId('clinic_id')->nullable()->after('organization_id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('units', 'code')) {
                $table->string('code', 50)->nullable()->after('name')->index();
            }

            if (! Schema::hasColumn('units', 'document')) {
                $table->string('document', 30)->nullable()->after('code')->index();
            }

            if (! Schema::hasColumn('units', 'cnes')) {
                $table->string('cnes', 30)->nullable()->after('document');
            }

            if (! Schema::hasColumn('units', 'type')) {
                $table->string('type')->default('branch')->after('cnes');
            }

            if (! Schema::hasColumn('units', 'timezone')) {
                $table->string('timezone')->default('America/Sao_Paulo')->after('type');
            }

            if (! Schema::hasColumn('units', 'active')) {
                $table->boolean('active')->default(true)->after('address')->index();
            }

            if (! Schema::hasColumn('units', 'is_main')) {
                $table->boolean('is_main')->default(false)->after('active')->index();
            }

            foreach ([
                'address_zipcode' => 20,
                'address_street' => 255,
                'address_number' => 30,
                'address_complement' => 255,
                'address_district' => 255,
                'address_city' => 255,
                'address_state' => 2,
                'address_country' => 2,
            ] as $column => $length) {
                if (! Schema::hasColumn('units', $column)) {
                    $table->string($column, $length)->nullable();
                }
            }

            if (! Schema::hasColumn('units', 'metadata')) {
                $table->json('metadata')->nullable();
            }

            if (! Schema::hasColumn('units', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('units', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('units')) {
            return;
        }

        Schema::table('units', function (Blueprint $table): void {
            foreach (['created_by', 'updated_by', 'organization_id', 'clinic_id'] as $column) {
                if (Schema::hasColumn('units', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }

            foreach ([
                'uuid',
                'code',
                'document',
                'cnes',
                'type',
                'timezone',
                'active',
                'is_main',
                'address_zipcode',
                'address_street',
                'address_number',
                'address_complement',
                'address_district',
                'address_city',
                'address_state',
                'address_country',
                'metadata',
            ] as $column) {
                if (Schema::hasColumn('units', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
