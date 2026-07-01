<?php

namespace Database\Seeders;

use App\Models\Security\Permission;
use App\Models\Security\Role;
use App\Shared\Support\RbacMatrix;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RbacMatrix::roleDefinitions() as $slug => $definition) {
            $role = Role::query()->where('name', $slug)->firstOrFail();
            $permissions = $slug === 'master'
                ? Permission::query()->get()
                : Permission::query()->whereIn('name', $definition['permissions'])->get();
            $schedulePermissions = match ($slug) {
                'administrator' => ['hemodialysis_schedule.view', 'hemodialysis_schedule.board', 'hemodialysis_schedule.manage', 'hemodialysis_schedule.generate', 'hemodialysis_schedule.confirm', 'hemodialysis_schedule.cancel', 'hemodialysis_schedule.reschedule', 'hemodialysis_schedule.generate_session', 'hemodialysis_shifts.view', 'hemodialysis_shifts.manage', 'hemodialysis_schedule_blocks.view', 'hemodialysis_schedule_blocks.manage'],
                'doctor' => ['hemodialysis_schedule.view', 'hemodialysis_schedule.board'],
                'nurse' => ['hemodialysis_schedule.view', 'hemodialysis_schedule.board', 'hemodialysis_schedule.confirm', 'hemodialysis_schedule.generate_session'],
                'operator' => ['hemodialysis_schedule.view', 'hemodialysis_schedule.board', 'hemodialysis_schedule.manage', 'hemodialysis_schedule.cancel', 'hemodialysis_schedule.reschedule', 'hemodialysis_shifts.view', 'hemodialysis_schedule_blocks.view'],
                'auditor' => ['hemodialysis_schedule.view'],
                default => [],
            };
            $permissions = $permissions->merge(Permission::query()->whereIn('name', $schedulePermissions)->get())->unique('id');

            $role->syncPermissions($permissions);
            $permissionIds = $permissions->pluck('id')->all();

            DB::table('role_permission')
                ->where('role_id', $role->id)
                ->when($permissionIds !== [], fn ($query) => $query->whereNotIn('permission_id', $permissionIds))
                ->delete();

            DB::table('role_permission')->insertOrIgnore(
                collect($permissionIds)->map(fn (int $permissionId): array => [
                    'role_id' => $role->id,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
