<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\Unit;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use App\Modules\InsuranceBilling\Models\TissVersion;
use Illuminate\Database\Seeder;

class InsuranceBillingSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::query()->first();
        $provider = InsuranceProvider::query()->first();
        if (! $unit || ! $provider) {
            return;
        }$version = TissVersion::query()->firstOrCreate(['code' => 'PREPARED-INTERNAL-V1'], ['description' => 'Estrutura interna preparada para futura homologação TISS', 'schema_version' => 'internal-1', 'active' => true, 'metadata' => ['official_schema' => false]]);
        InsuranceBillingBatch::query()->firstOrCreate(['unit_id' => $unit->id, 'insurance_provider_id' => $provider->id, 'batch_number' => 'TISS-DEMO-'.now()->format('Ym')], ['insurance_plan_id' => InsurancePlan::query()->where('insurance_provider_id', $provider->id)->value('id'), 'tiss_version_id' => $version->id, 'competence_month' => now()->month, 'competence_year' => now()->year, 'status' => 'draft', 'metadata' => ['seeded' => true]]);
    }
}
