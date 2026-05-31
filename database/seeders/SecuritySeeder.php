<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class SecuritySeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionsSeeder::class,
            RolesSeeder::class,
            RolePermissionSeeder::class,
        ]);
    }
}
