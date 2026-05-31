<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'first_name')) {
                    $table->string('first_name')->nullable()->after('id');
                }

                if (! Schema::hasColumn('users', 'last_name')) {
                    $table->string('last_name')->nullable()->after('first_name');
                }

                if (! Schema::hasColumn('users', 'role')) {
                    $table->string('role')->default('receptionist')->index()->after('password');
                }

                if (! Schema::hasColumn('users', 'must_change_password')) {
                    $table->boolean('must_change_password')->default(true)->after('is_active');
                }

                if (! Schema::hasColumn('users', 'avatar')) {
                    $table->string('avatar')->nullable()->after('last_login_ip');
                }

                if (! Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 30)->nullable()->after('avatar');
                }

                if (! Schema::hasColumn('users', 'cpf')) {
                    $table->string('cpf', 14)->nullable()->unique()->after('phone');
                }

                if (! Schema::hasColumn('users', 'birth_date')) {
                    $table->date('birth_date')->nullable()->after('cpf');
                }

                if (! Schema::hasColumn('users', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->after('birth_date')->constrained('users')->nullOnDelete();
                }

                if (! Schema::hasColumn('users', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                }
            });

            if (Schema::hasColumn('users', 'name')) {
                DB::table('users')->whereNull('first_name')->orderBy('id')->get(['id', 'name'])->each(function (object $user): void {
                    $parts = preg_split('/\s+/', trim((string) $user->name), 2);

                    DB::table('users')->where('id', $user->id)->update([
                        'first_name' => $parts[0] ?: 'Usuario',
                        'last_name' => $parts[1] ?? 'NephroCore',
                    ]);
                });
            }
        }

        if (Schema::hasTable('permission_role') && ! Schema::hasTable('role_permission')) {
            Schema::rename('permission_role', 'role_permission');
        }

        if (! Schema::hasTable('user_permission')) {
            Schema::create('user_permission', function (Blueprint $table): void {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
                $table->boolean('allowed')->default(true);
                $table->timestamps();
                $table->primary(['user_id', 'permission_id']);
            });
        }

        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table): void {
                if (Schema::hasColumn('audit_logs', 'event') && ! Schema::hasColumn('audit_logs', 'action')) {
                    $table->renameColumn('event', 'action');
                }

                if (Schema::hasColumn('audit_logs', 'auditable_type') && ! Schema::hasColumn('audit_logs', 'entity_type')) {
                    $table->renameColumn('auditable_type', 'entity_type');
                }

                if (Schema::hasColumn('audit_logs', 'auditable_id') && ! Schema::hasColumn('audit_logs', 'entity_id')) {
                    $table->renameColumn('auditable_id', 'entity_id');
                }
            });
        }
    }

    public function down(): void
    {
        // Migration de compatibilidade sem rollback destrutivo para preservar dados de seguranca.
    }
};
