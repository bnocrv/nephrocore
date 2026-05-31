<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('employees', 'first_name')) {
                $table->string('first_name')->nullable()->after('unit_id');
            }
            if (! Schema::hasColumn('employees', 'last_name')) {
                $table->string('last_name')->nullable()->after('first_name');
            }
            if (! Schema::hasColumn('employees', 'cpf')) {
                $table->string('cpf', 14)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('employees', 'department')) {
                $table->string('department')->nullable()->after('job_title');
            }
            if (! Schema::hasColumn('employees', 'hired_at')) {
                $table->date('hired_at')->nullable()->after('email');
            }
        });

        Schema::table('doctors', function (Blueprint $table): void {
            if (! Schema::hasColumn('doctors', 'crm_state')) {
                $table->string('crm_state', 2)->nullable()->after('crm');
            }
            if (! Schema::hasColumn('doctors', 'phone')) {
                $table->string('phone')->nullable()->after('specialty');
            }
            if (! Schema::hasColumn('doctors', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
        });

        Schema::table('health_insurance_providers', function (Blueprint $table): void {
            if (! Schema::hasColumn('health_insurance_providers', 'tax_id')) {
                $table->string('tax_id', 18)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('health_insurance_providers', 'ans_code')) {
                $table->string('ans_code')->nullable()->unique()->after('tax_id');
            }
        });

        Schema::table('units', function (Blueprint $table): void {
            if (! Schema::hasColumn('units', 'technical_responsible')) {
                $table->string('technical_responsible')->nullable()->after('phone');
            }
        });

        Schema::table('rooms', function (Blueprint $table): void {
            if (! Schema::hasColumn('rooms', 'capacity')) {
                $table->unsignedSmallInteger('capacity')->default(1)->after('name');
            }
        });

        Schema::table('equipment', function (Blueprint $table): void {
            if (! Schema::hasColumn('equipment', 'manufacturer')) {
                $table->string('manufacturer')->nullable()->after('serial_number');
            }
            if (! Schema::hasColumn('equipment', 'model')) {
                $table->string('model')->nullable()->after('manufacturer');
            }
            if (! Schema::hasColumn('equipment', 'next_maintenance_at')) {
                $table->date('next_maintenance_at')->nullable()->after('last_maintenance_at');
            }
        });

        Schema::table('suppliers', function (Blueprint $table): void {
            if (! Schema::hasColumn('suppliers', 'contact_name')) {
                $table->string('contact_name')->nullable()->after('tax_id');
            }
            if (! Schema::hasColumn('suppliers', 'address')) {
                $table->string('address')->nullable()->after('email');
            }
        });

        if (! Schema::hasTable('medications')) {
            Schema::create('medications', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('active_ingredient')->nullable();
                $table->string('presentation')->nullable();
                $table->string('unit_of_measure')->default('unit');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('supplies')) {
            Schema::create('supplies', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('category')->nullable()->index();
                $table->string('unit_of_measure')->default('unit');
                $table->decimal('minimum_stock', 12, 3)->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supplies');
        Schema::dropIfExists('medications');
    }
};
