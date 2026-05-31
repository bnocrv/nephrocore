<?php

namespace Database\Seeders;

use App\Models\Security\Permission;
use App\Shared\Support\RbacMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RbacMatrix::permissions() as $index => $definition) {
            $permission = Permission::query()
                ->where('slug', $definition['name'])
                ->orWhere('name', $definition['name'])
                ->first() ?: new Permission();

            $permission->forceFill([
                'name' => $definition['name'],
                'slug' => $definition['name'],
                'label' => $definition['label'],
                'guard_name' => 'web',
                'module' => $definition['module'],
                'action' => $definition['action'],
                'scope' => $definition['scope'] ?? null,
                'sort_order' => $index + 1,
                'description' => $definition['description'],
            ])->save();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
