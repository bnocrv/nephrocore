<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('default_price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('billing_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('health_insurance_provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guide_number')->unique();
            $table->date('issued_at')->index();
            $table->string('status')->default('open')->index();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_guide_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('procedure_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('competence_date')->index();
            $table->string('status')->default('pending')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('denials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->constrained()->cascadeOnDelete();
            $table->string('reason');
            $table->decimal('amount', 12, 2);
            $table->date('denied_at')->index();
            $table->text('appeal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('accounts_payable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('due_date')->index();
            $table->date('paid_at')->nullable();
            $table->string('status')->default('open')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('accounts_receivable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('health_insurance_provider_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('billing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->date('due_date')->index();
            $table->date('received_at')->nullable();
            $table->string('status')->default('open')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts_receivable');
        Schema::dropIfExists('accounts_payable');
        Schema::dropIfExists('denials');
        Schema::dropIfExists('billings');
        Schema::dropIfExists('billing_guides');
        Schema::dropIfExists('procedures');
    }
};
