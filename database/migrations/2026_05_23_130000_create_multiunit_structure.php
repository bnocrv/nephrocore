<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organizations')) {
            Schema::create('organizations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('legal_name');
                $table->string('trade_name');
                $table->string('document')->index();
                $table->string('document_type')->default('cnpj');
                $table->string('email')->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('website')->nullable();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('clinics')) {
            Schema::create('clinics', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->string('legal_name');
                $table->string('trade_name');
                $table->string('document')->index();
                $table->string('cnes')->nullable();
                $table->string('state_registration')->nullable();
                $table->string('municipal_registration')->nullable();
                $table->string('email')->nullable();
                $table->string('phone', 30)->nullable();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('organization_id');
            });
        }

        if (! Schema::hasTable('units')) {
            Schema::create('units', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('code');
                $table->string('document')->index();
                $table->string('cnes')->nullable();
                $table->string('type')->default('branch');
                $table->string('timezone')->default('America/Sao_Paulo');
                $table->string('email')->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('address_zipcode', 20)->nullable();
                $table->string('address_street')->nullable();
                $table->string('address_number', 30)->nullable();
                $table->string('address_complement')->nullable();
                $table->string('address_district')->nullable();
                $table->string('address_city')->nullable();
                $table->string('address_state', 2)->nullable();
                $table->string('address_country')->default('BR');
                $table->boolean('active')->default(true)->index();
                $table->boolean('is_main')->default(false)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['clinic_id', 'code']);
                $table->index(['organization_id', 'clinic_id']);
            });
        }

        if (! Schema::hasTable('unit_user')) {
            Schema::create('unit_user', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
                $table->string('role_context')->nullable();
                $table->boolean('is_default')->default(false);
                $table->boolean('active')->default(true)->index();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'unit_id']);
                $table->index(['user_id', 'unit_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_user');
        Schema::dropIfExists('units');
        Schema::dropIfExists('clinics');
        Schema::dropIfExists('organizations');
    }
};
