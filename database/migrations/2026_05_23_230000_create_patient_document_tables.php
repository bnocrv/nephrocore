<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_document_categories')) {
            Schema::create('patient_document_categories', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('name');
                $table->string('slug')->index();
                $table->text('description')->nullable();
                $table->string('icon')->nullable();
                $table->string('color', 32)->nullable();
                $table->boolean('requires_expiration_date')->default(false);
                $table->boolean('requires_approval')->default(false);
                $table->boolean('is_required')->default(false);
                $table->boolean('active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'slug']);
            });
        }

        if (! Schema::hasTable('patient_documents')) {
            Schema::create('patient_documents', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('patient_document_categories')->nullOnDelete();
                $table->unsignedBigInteger('current_version_id')->nullable();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('document_number')->nullable();
                $table->string('issuer')->nullable();
                $table->string('document_type')->index();
                $table->string('status')->index();
                $table->string('confidentiality_level')->index();
                $table->date('issued_at')->nullable();
                $table->date('expires_at')->nullable()->index();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable();
                $table->boolean('active')->default(true);
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['unit_id', 'patient_id']);
                $table->index(['patient_id', 'category_id']);
            });
        } else {
            Schema::table('patient_documents', function (Blueprint $table): void {
                if (! Schema::hasColumn('patient_documents', 'uuid')) {
                    $table->uuid('uuid')->nullable()->unique()->after('id');
                }
                if (! Schema::hasColumn('patient_documents', 'unit_id')) {
                    $table->foreignId('unit_id')->nullable()->after('uuid')->constrained('units')->nullOnDelete();
                }
                if (! Schema::hasColumn('patient_documents', 'category_id')) {
                    $table->foreignId('category_id')->nullable()->after('patient_id')->constrained('patient_document_categories')->nullOnDelete();
                }
                if (! Schema::hasColumn('patient_documents', 'current_version_id')) {
                    $table->unsignedBigInteger('current_version_id')->nullable()->after('category_id');
                }
                if (! Schema::hasColumn('patient_documents', 'description')) {
                    $table->text('description')->nullable()->after('title');
                }
                if (! Schema::hasColumn('patient_documents', 'document_number')) {
                    $table->string('document_number')->nullable()->after('description');
                }
                if (! Schema::hasColumn('patient_documents', 'issuer')) {
                    $table->string('issuer')->nullable()->after('document_number');
                }
                if (! Schema::hasColumn('patient_documents', 'document_type')) {
                    $table->string('document_type')->default('administrative')->after('issuer')->index();
                }
                if (! Schema::hasColumn('patient_documents', 'status')) {
                    $table->string('status')->default('pending_review')->after('document_type')->index();
                }
                if (! Schema::hasColumn('patient_documents', 'confidentiality_level')) {
                    $table->string('confidentiality_level')->default('normal')->after('status')->index();
                }
                if (! Schema::hasColumn('patient_documents', 'issued_at')) {
                    $table->date('issued_at')->nullable()->after('confidentiality_level');
                }
                if (! Schema::hasColumn('patient_documents', 'expires_at')) {
                    $table->date('expires_at')->nullable()->after('issued_at')->index();
                }
                if (! Schema::hasColumn('patient_documents', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('expires_at');
                }
                if (! Schema::hasColumn('patient_documents', 'rejected_at')) {
                    $table->timestamp('rejected_at')->nullable()->after('approved_at');
                }
                if (! Schema::hasColumn('patient_documents', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->after('rejected_at')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('patient_documents', 'rejected_by')) {
                    $table->foreignId('rejected_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('patient_documents', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('rejected_by');
                }
                if (! Schema::hasColumn('patient_documents', 'active')) {
                    $table->boolean('active')->default(true)->after('rejection_reason');
                }
                if (! Schema::hasColumn('patient_documents', 'metadata')) {
                    $table->json('metadata')->nullable()->after('active');
                }
                if (! Schema::hasColumn('patient_documents', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('metadata')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('patient_documents', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasColumn('patient_documents', 'uuid')) {
            DB::table('patient_documents')->whereNull('uuid')->orderBy('id')->get(['id'])->each(
                fn (object $row) => DB::table('patient_documents')->where('id', $row->id)->update(['uuid' => (string) Str::uuid()])
            );
        }

        if (Schema::hasColumn('patient_documents', 'unit_id')) {
            DB::table('patient_documents')
                ->whereNull('patient_documents.unit_id')
                ->join('patients', 'patient_documents.patient_id', '=', 'patients.id')
                ->update(['patient_documents.unit_id' => DB::raw('patients.unit_id')]);
        }

        if (! Schema::hasTable('patient_document_versions')) {
            Schema::create('patient_document_versions', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('patient_document_id')->constrained('patient_documents')->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->string('original_name');
                $table->string('stored_name');
                $table->string('disk')->default('local');
                $table->string('path');
                $table->string('mime_type');
                $table->string('extension', 16);
                $table->unsignedBigInteger('size_bytes');
                $table->string('checksum', 128)->index();
                $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('uploaded_at');
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->unique(['patient_document_id', 'version_number'], 'pdv_document_version_unique');
                $table->index(['patient_document_id', 'uploaded_by'], 'pdv_document_uploaded_idx');
            });
        }

        try {
            Schema::table('patient_documents', function (Blueprint $table): void {
                $table->foreign('current_version_id')->references('id')->on('patient_document_versions')->nullOnDelete();
            });
        } catch (\Throwable) {
            // Compatibilidade para bancos que já possuem a FK criada.
        }

        return;

        Schema::create('patient_document_categories', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->index();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('color', 32)->nullable();
            $table->boolean('requires_expiration_date')->default(false);
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_required')->default(false);
            $table->boolean('active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'slug']);
        });

        Schema::create('patient_documents', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('patient_document_categories')->nullOnDelete();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('document_number')->nullable();
            $table->string('issuer')->nullable();
            $table->string('document_type')->index();
            $table->string('status')->index();
            $table->string('confidentiality_level')->index();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->boolean('active')->default(true);
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['unit_id', 'patient_id']);
            $table->index(['patient_id', 'category_id']);
        });

        Schema::create('patient_document_versions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('patient_document_id')->constrained('patient_documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime_type');
            $table->string('extension', 16);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 128)->index();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('uploaded_at');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['patient_document_id', 'version_number'], 'pdv_document_version_unique');
            $table->index(['patient_document_id', 'uploaded_by'], 'pdv_document_uploaded_idx');
        });

        Schema::table('patient_documents', function (Blueprint $table): void {
            $table->foreign('current_version_id')->references('id')->on('patient_document_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('patient_documents', function (Blueprint $table): void {
            $table->dropForeign(['current_version_id']);
        });
        Schema::dropIfExists('patient_document_versions');
        Schema::dropIfExists('patient_documents');
        Schema::dropIfExists('patient_document_categories');
    }
};
