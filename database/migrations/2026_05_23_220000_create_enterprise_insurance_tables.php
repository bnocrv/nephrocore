<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_providers', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('code')->nullable()->index();
            $table->string('legal_name')->index();
            $table->string('trade_name')->nullable();
            $table->string('document')->nullable();
            $table->string('ans_code')->nullable()->index();
            $table->string('type')->index();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            $table->string('zipcode', 12)->nullable();
            $table->string('street')->nullable();
            $table->string('number', 30)->nullable();
            $table->string('complement')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 2)->nullable();
            $table->string('country')->nullable();
            $table->boolean('supports_authorization')->default(false);
            $table->boolean('supports_tiss')->default(false);
            $table->boolean('requires_guide')->default(false);
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('unit_id');
        });

        Schema::create('insurance_plans', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('insurance_provider_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('code')->nullable()->index();
            $table->string('name')->index();
            $table->string('category')->index();
            $table->string('coverage_type')->index();
            $table->string('accommodation_type')->nullable();
            $table->boolean('requires_authorization')->default(false);
            $table->boolean('requires_referral')->default(false);
            $table->boolean('emergency_coverage')->default(true);
            $table->boolean('dialysis_coverage')->default(true);
            $table->boolean('active')->default(true)->index();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('insurance_provider_id');
        });

        Schema::create('patient_insurances', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_provider_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('membership_number')->index();
            $table->string('card_number')->nullable();
            $table->string('authorization_code')->nullable();
            $table->string('holder_name')->nullable();
            $table->string('holder_document')->nullable();
            $table->string('relationship_type')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status')->index();
            $table->boolean('is_primary')->default(false)->index();
            $table->boolean('active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['patient_id', 'active']);
            $table->index('insurance_provider_id');
            $table->index('insurance_plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_insurances');
        Schema::dropIfExists('insurance_plans');
        Schema::dropIfExists('insurance_providers');
    }
};
