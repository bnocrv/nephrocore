<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            if (! Schema::hasColumn('roles', 'guard_name')) {
                $table->string('guard_name')->default('web')->after('slug');
            }

            if (! Schema::hasColumn('roles', 'label')) {
                $table->string('label')->nullable()->after('name');
            }
        });

        Schema::table('permissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('permissions', 'guard_name')) {
                $table->string('guard_name')->default('web')->after('slug');
            }

            if (! Schema::hasColumn('permissions', 'label')) {
                $table->string('label')->nullable()->after('name');
            }

            if (! Schema::hasColumn('permissions', 'action')) {
                $table->string('action')->nullable()->after('module');
            }

            if (! Schema::hasColumn('permissions', 'scope')) {
                $table->string('scope')->nullable()->after('action');
            }

            if (! Schema::hasColumn('permissions', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('scope');
            }
        });

        DB::table('roles')->whereNull('label')->update(['label' => DB::raw('name')]);
        DB::table('roles')->update([
            'name' => DB::raw('slug'),
            'guard_name' => 'web',
        ]);

        DB::table('permissions')->whereNull('label')->update(['label' => DB::raw('name')]);
        DB::table('permissions')->update([
            'name' => DB::raw('slug'),
            'guard_name' => 'web',
        ]);

        if (! Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (Blueprint $table): void {
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
                $table->primary(['permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
            });
        }

        if (! Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (Blueprint $table): void {
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
                $table->primary(['role_id', 'model_id', 'model_type'], 'model_has_roles_role_model_type_primary');
            });
        }

        if (! Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table): void {
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');

        Schema::table('permissions', function (Blueprint $table): void {
            foreach (['sort_order', 'scope', 'action', 'label', 'guard_name'] as $column) {
                if (Schema::hasColumn('permissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('roles', function (Blueprint $table): void {
            foreach (['label', 'guard_name'] as $column) {
                if (Schema::hasColumn('roles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
