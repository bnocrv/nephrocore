<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_document_versions')) {
            return;
        }

        try {
            Schema::table('patient_document_versions', function (Blueprint $table): void {
                $table->unique(['patient_document_id', 'version_number'], 'pdv_document_version_unique');
            });
        } catch (\Throwable) {
            // Índice já existente em instalações novas.
        }

        try {
            Schema::table('patient_document_versions', function (Blueprint $table): void {
                $table->index(['patient_document_id', 'uploaded_by'], 'pdv_document_uploaded_idx');
            });
        } catch (\Throwable) {
            // Índice já existente em instalações novas.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('patient_document_versions')) {
            return;
        }

        try {
            Schema::table('patient_document_versions', fn (Blueprint $table) => $table->dropUnique('pdv_document_version_unique'));
            Schema::table('patient_document_versions', fn (Blueprint $table) => $table->dropIndex('pdv_document_uploaded_idx'));
        } catch (\Throwable) {
            //
        }
    }
};
