<?php

namespace Database\Seeders;

use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Billing\Models\PatientInsurance;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Database\Seeder;

class InsuranceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $providers = collect([
            ['legal_name' => 'Unimed Cooperativa Médica', 'trade_name' => 'Unimed', 'ans_code' => '000701', 'type' => 'insurance', 'supports_tiss' => true, 'supports_authorization' => true, 'requires_guide' => true],
            ['legal_name' => 'Amil Assistência Médica', 'trade_name' => 'Amil', 'ans_code' => '326305', 'type' => 'insurance', 'supports_tiss' => true, 'supports_authorization' => true, 'requires_guide' => true],
            ['legal_name' => 'Bradesco Saúde S/A', 'trade_name' => 'Bradesco Saúde', 'ans_code' => '005711', 'type' => 'insurance', 'supports_tiss' => true, 'supports_authorization' => true, 'requires_guide' => true],
            ['legal_name' => 'Sul América Companhia de Seguro Saúde', 'trade_name' => 'SulAmérica', 'ans_code' => '006246', 'type' => 'insurance', 'supports_tiss' => true, 'supports_authorization' => true, 'requires_guide' => true],
            ['legal_name' => 'Particular', 'trade_name' => 'Particular', 'ans_code' => null, 'type' => 'self_pay', 'supports_tiss' => false, 'supports_authorization' => false, 'requires_guide' => false],
        ])->map(fn (array $data) => InsuranceProvider::query()->firstOrCreate(['legal_name' => $data['legal_name']], $data + ['uuid' => (string) \Illuminate\Support\Str::uuid(), 'active' => true]));

        $providers->each(function (InsuranceProvider $provider): void {
            foreach (['Essencial HD' => 'dialysis', 'Completo Empresarial' => 'full'] as $name => $coverage) {
                InsurancePlan::query()->firstOrCreate([
                    'insurance_provider_id' => $provider->id,
                    'name' => $name,
                ], [
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'category' => $provider->type === 'self_pay' ? 'self_pay' : 'corporate',
                    'coverage_type' => $coverage,
                    'requires_authorization' => $provider->supports_authorization,
                    'requires_referral' => false,
                    'emergency_coverage' => true,
                    'dialysis_coverage' => true,
                    'active' => true,
                ]);
            }
        });

        Patient::query()->limit(5)->get()->each(function (Patient $patient, int $index) use ($providers): void {
            $provider = $providers[$index % $providers->count()];
            $plan = $provider->plans()->first();
            PatientInsurance::query()->firstOrCreate([
                'patient_id' => $patient->id,
                'insurance_provider_id' => $provider->id,
                'membership_number' => 'DEM'.str_pad((string) $patient->id, 6, '0', STR_PAD_LEFT),
            ], [
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'insurance_plan_id' => $plan?->id,
                'unit_id' => $patient->unit_id ?: \DB::table('units')->value('id'),
                'status' => 'active',
                'is_primary' => true,
                'active' => true,
                'valid_from' => now()->subMonths(2),
                'valid_until' => now()->addMonths(10),
            ]);
        });
    }
}
