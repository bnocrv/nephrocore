<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SecuritySeeder::class,
            MasterUserSeeder::class,
            SystemSettingsSeeder::class,
            BaseRegistrySeeder::class,
            InventorySeeder::class,
            SchedulingRuleSeeder::class,
            HealthcareProfessionalSeeder::class,
            ProfessionalRosterSeeder::class,
        ]);

        if (config('nephrocore.system.demo_mode')) {
            $this->call(DemoSeeder::class);
        }
    }
}
