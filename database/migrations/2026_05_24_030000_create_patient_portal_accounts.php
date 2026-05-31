<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_portal_accounts')) {
            Schema::create('patient_portal_accounts', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
                $table->string('email')->index();
                $table->string('password')->nullable();
                $table->boolean('active')->default(false)->index();
                $table->timestamp('email_verified_at')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->string('invitation_token')->nullable()->unique();
                $table->timestamp('invitation_sent_at')->nullable();
                $table->timestamp('invitation_accepted_at')->nullable();
                $table->timestamp('password_changed_at')->nullable();
                $table->timestamp('terms_accepted_at')->nullable();
                $table->timestamp('privacy_policy_accepted_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['patient_id', 'email']);
                $table->index(['unit_id', 'active']);
            });
        }

        Schema::table('patient_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('patient_documents', 'patient_visible')) {
                $table->boolean('patient_visible')->default(false)->index()->after('active');
            }
            if (! Schema::hasColumn('patient_documents', 'patient_visible_from')) {
                $table->timestamp('patient_visible_from')->nullable()->after('patient_visible');
            }
            if (! Schema::hasColumn('patient_documents', 'patient_visible_until')) {
                $table->timestamp('patient_visible_until')->nullable()->after('patient_visible_from');
            }
        });

        Schema::table('patient_timeline_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('patient_timeline_events', 'patient_visible')) {
                $table->boolean('patient_visible')->default(false)->index()->after('is_important');
            }
            if (! Schema::hasColumn('patient_timeline_events', 'patient_visible_from')) {
                $table->timestamp('patient_visible_from')->nullable()->after('patient_visible');
            }
            if (! Schema::hasColumn('patient_timeline_events', 'patient_visible_until')) {
                $table->timestamp('patient_visible_until')->nullable()->after('patient_visible_from');
            }
        });
    }

    public function down(): void
    {
        Schema::table('patient_timeline_events', function (Blueprint $table): void {
            foreach (['patient_visible_until', 'patient_visible_from', 'patient_visible'] as $column) {
                if (Schema::hasColumn('patient_timeline_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('patient_documents', function (Blueprint $table): void {
            foreach (['patient_visible_until', 'patient_visible_from', 'patient_visible'] as $column) {
                if (Schema::hasColumn('patient_documents', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('patient_portal_accounts');
    }
};
