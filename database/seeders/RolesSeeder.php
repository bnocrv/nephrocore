<?php

namespace Database\Seeders;

use App\Models\Security\Role;
use App\Shared\Support\RbacMatrix;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RbacMatrix::roleDefinitions() as $slug => $definition) {
            $role = Role::query()
                ->where('slug', $slug)
                ->orWhere('name', $slug)
                ->first() ?: new Role();

            $role->forceFill([
                'name' => $slug,
                'slug' => $slug,
                'label' => $definition['label'],
                'guard_name' => 'web',
                'description' => $definition['description'],
                'is_system' => true,
            ])->save();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
