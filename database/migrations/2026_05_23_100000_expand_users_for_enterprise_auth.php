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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'uuid')) {
                $table->uuid('uuid')->nullable()->unique()->after('id');
            }

            if (! Schema::hasColumn('users', 'document')) {
                $table->string('document', 32)->nullable()->index()->after('phone');
            }

            if (! Schema::hasColumn('users', 'active')) {
                $table->boolean('active')->default(true)->index()->after('role');
            }

            if (! Schema::hasColumn('users', 'password_changed_at')) {
                $table->timestamp('password_changed_at')->nullable()->after('last_login_ip');
            }

            if (! Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('password_changed_at');
            }

            if (! Schema::hasColumn('users', 'timezone')) {
                $table->string('timezone', 64)->default('America/Sao_Paulo')->after('two_factor_enabled');
            }

            if (! Schema::hasColumn('users', 'locale')) {
                $table->string('locale', 12)->default('pt_BR')->after('timezone');
            }
        });

        DB::table('users')
            ->whereNull('uuid')
            ->orderBy('id')
            ->get(['id'])
            ->each(fn (object $user) => DB::table('users')->where('id', $user->id)->update(['uuid' => (string) Str::uuid()]));

        if (Schema::hasColumn('users', 'cpf')) {
            DB::table('users')->whereNull('document')->update(['document' => DB::raw('cpf')]);
        }

        if (Schema::hasColumn('users', 'is_active')) {
            DB::table('users')->update(['active' => DB::raw('is_active')]);
        }

        DB::table('users')->whereNull('password_changed_at')->update(['password_changed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            foreach (['locale', 'timezone', 'two_factor_enabled', 'password_changed_at', 'active', 'document', 'uuid'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
