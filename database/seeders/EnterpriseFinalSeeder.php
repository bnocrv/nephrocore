<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class EnterpriseFinalSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SecuritySeeder::class,
            MasterUserSeeder::class,
            SystemSettingsSeeder::class,
            BaseRegistrySeeder::class,
            DemoSeeder::class,
            InsuranceDemoSeeder::class,
            DialysisFacilitySeeder::class,
            DialysisMachineSeeder::class,
            HemodialysisScheduleSeeder::class,
            InventorySeeder::class,
            InventoryTraceabilitySeeder::class,
            InventorySafetySeeder::class,
            PurchaseSeeder::class,
            PatientConsumptionSeeder::class,
            FinancialSeeder::class,
            SusSeeder::class,
            InsuranceBillingSeeder::class,
            FinancialReportSeeder::class,
        ]);
    }
}
