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
        Schema::table('audit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_logs', 'uuid')) {
                $table->uuid('uuid')->nullable()->after('id')->unique();
            }
            if (! Schema::hasColumn('audit_logs', 'session_id')) {
                $table->string('session_id')->nullable()->after('user_id')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'module')) {
                $table->string('module')->default('system')->after('session_id')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'event')) {
                $table->string('event')->nullable()->after('action')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'auditable_type')) {
                $table->string('auditable_type')->nullable()->after('event');
            }
            if (! Schema::hasColumn('audit_logs', 'auditable_id')) {
                $table->unsignedBigInteger('auditable_id')->nullable()->after('auditable_type');
            }
            if (! Schema::hasColumn('audit_logs', 'subject_type')) {
                $table->string('subject_type')->nullable()->after('auditable_id');
            }
            if (! Schema::hasColumn('audit_logs', 'subject_id')) {
                $table->unsignedBigInteger('subject_id')->nullable()->after('subject_type');
            }
            if (! Schema::hasColumn('audit_logs', 'severity')) {
                $table->string('severity')->default('info')->after('subject_id')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'status')) {
                $table->string('status')->default('success')->after('severity')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'description')) {
                $table->text('description')->nullable()->after('status');
            }
            if (! Schema::hasColumn('audit_logs', 'metadata')) {
                $table->json('metadata')->nullable()->after('new_values');
            }
            if (! Schema::hasColumn('audit_logs', 'route_name')) {
                $table->string('route_name')->nullable()->after('user_agent');
            }
            if (! Schema::hasColumn('audit_logs', 'url')) {
                $table->text('url')->nullable()->after('route_name');
            }
            if (! Schema::hasColumn('audit_logs', 'method')) {
                $table->string('method', 12)->nullable()->after('url');
            }
            if (! Schema::hasColumn('audit_logs', 'source')) {
                $table->string('source')->default('web')->after('method');
            }
            if (! Schema::hasColumn('audit_logs', 'occurred_at')) {
                $table->timestamp('occurred_at')->nullable()->after('source')->index();
            }
            if (! Schema::hasColumn('audit_logs', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }

            $table->index(['auditable_type', 'auditable_id'], 'audit_logs_auditable_index');
            $table->index('action', 'audit_logs_action_index');
            $table->index('ip_address', 'audit_logs_ip_address_index');
        });

        DB::table('audit_logs')
            ->whereNull('uuid')
            ->orderBy('id')
            ->get(['id'])
            ->each(fn ($log) => DB::table('audit_logs')->where('id', $log->id)->update(['uuid' => (string) Str::uuid()]));

        DB::table('audit_logs')->whereNull('event')->update(['event' => DB::raw('action')]);
        DB::table('audit_logs')->whereNull('auditable_type')->update(['auditable_type' => DB::raw('entity_type')]);
        DB::table('audit_logs')->whereNull('auditable_id')->update(['auditable_id' => DB::raw('entity_id')]);
        DB::table('audit_logs')->whereNull('occurred_at')->update(['occurred_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            foreach ([
                'audit_logs_auditable_index',
                'audit_logs_action_index',
                'audit_logs_ip_address_index',
            ] as $index) {
                try {
                    $table->dropIndex($index);
                } catch (Throwable) {
                    //
                }
            }
        });
    }
};
