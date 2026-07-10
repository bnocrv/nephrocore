<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('financial_cost_centers')) {
            Schema::create('financial_cost_centers', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->text('description')->nullable();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('financial_categories')) {
            Schema::create('financial_categories', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name');
                $table->string('code')->index();
                $table->string('category_type')->index();
                $table->foreignId('parent_id')->nullable()->constrained('financial_categories')->nullOnDelete();
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['unit_id', 'code']);
            });
        }

        if (! Schema::hasTable('financial_accounts')) {
            Schema::create('financial_accounts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('bank_name')->nullable();
                $table->string('account_name');
                $table->string('account_type')->index();
                $table->string('agency')->nullable();
                $table->string('account_number')->nullable();
                $table->decimal('balance', 14, 2)->default(0);
                $table->boolean('active')->default(true)->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('financial_transactions')) {
            Schema::create('financial_transactions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
                $table->foreignId('cost_center_id')->nullable()->constrained('financial_cost_centers')->nullOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('financial_categories')->nullOnDelete();
                $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
                $table->string('transaction_type')->index();
                $table->string('status')->index();
                $table->string('document_number')->nullable()->index();
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->date('due_date')->nullable()->index();
                $table->timestamp('paid_at')->nullable()->index();
                $table->decimal('amount', 14, 2);
                $table->decimal('discount_amount', 14, 2)->nullable();
                $table->decimal('interest_amount', 14, 2)->nullable();
                $table->decimal('penalty_amount', 14, 2)->nullable();
                $table->decimal('net_amount', 14, 2)->nullable();
                $table->text('description')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['reference_type', 'reference_id']);
                $table->index(['unit_id', 'status', 'due_date']);
            });
        }

        if (! Schema::hasTable('financial_cash_flows')) {
            Schema::create('financial_cash_flows', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('transaction_id')->nullable()->constrained('financial_transactions')->nullOnDelete();
                $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
                $table->string('flow_type')->index();
                $table->timestamp('occurred_at')->index();
                $table->decimal('amount', 14, 2);
                $table->decimal('balance_after', 14, 2)->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['unit_id', 'occurred_at']);
            });
        }

        if (! Schema::hasTable('financial_dre_snapshots')) {
            Schema::create('financial_dre_snapshots', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->unsignedTinyInteger('reference_month');
                $table->unsignedSmallInteger('reference_year');
                $table->decimal('gross_revenue', 14, 2)->default(0);
                $table->decimal('operational_expenses', 14, 2)->default(0);
                $table->decimal('payroll_expenses', 14, 2)->default(0);
                $table->decimal('supply_expenses', 14, 2)->default(0);
                $table->decimal('tax_expenses', 14, 2)->default(0);
                $table->decimal('net_profit', 14, 2)->default(0);
                $table->timestamp('generated_at');
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->unique(['unit_id', 'reference_month', 'reference_year'], 'financial_dre_unique_period');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_dre_snapshots');
        Schema::dropIfExists('financial_cash_flows');
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('financial_accounts');
        Schema::dropIfExists('financial_categories');
        Schema::dropIfExists('financial_cost_centers');
    }
};
