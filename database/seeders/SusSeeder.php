<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Administration\Models\Unit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Sus\Enums\SusApacItemStatus;
use App\Modules\Sus\Enums\SusApacStatus;
use App\Modules\Sus\Enums\SusBillingStatus;
use App\Modules\Sus\Enums\SusBillingType;
use App\Modules\Sus\Enums\SusBpaStatus;
use App\Modules\Sus\Enums\SusGlossSeverity;
use App\Modules\Sus\Enums\SusGlossStatus;
use App\Modules\Sus\Enums\SusGlossType;
use App\Modules\Sus\Models\SusApac;
use App\Modules\Sus\Models\SusBilling;
use App\Modules\Sus\Models\SusBpa;
use App\Modules\Sus\Models\SusCompetency;
use App\Modules\Sus\Models\SusGloss;
use Illuminate\Database\Seeder;

class SusSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::query()->first();
        $patient = Patient::query()->when($unit, fn ($q) => $q->where('unit_id', $unit->id))->first();
        if (! $unit || ! $patient) {
            return;
        }$actor = User::query()->first();
        $c = SusCompetency::query()->firstOrCreate(['unit_id' => $unit->id, 'month' => now()->month, 'year' => now()->year], ['reference' => now()->format('Y-m'), 'status' => 'open', 'opened_at' => now(), 'metadata' => ['seeded' => true]]);
        $a = SusApac::query()->firstOrCreate(['unit_id' => $unit->id, 'patient_id' => $patient->id, 'competency_id' => $c->id, 'procedure_code' => '0305010107'], ['procedure_name' => 'Sessão de hemodiálise ambulatorial', 'status' => SusApacStatus::Active->value, 'start_date' => now()->startOfMonth(), 'end_date' => now()->endOfMonth(), 'approved_sessions' => 13, 'created_by' => $actor?->id, 'updated_by' => $actor?->id, 'metadata' => ['seeded' => true]]);
        $bpa = SusBpa::query()->firstOrCreate(['unit_id' => $unit->id, 'competency_id' => $c->id, 'bpa_number' => 'BPA-DEMO-'.$c->reference], ['status' => SusBpaStatus::Generated->value, 'generated_at' => now(), 'metadata' => ['seeded' => true]]);
        $billing = SusBilling::query()->firstOrCreate(['unit_id' => $unit->id, 'competency_id' => $c->id, 'billing_type' => SusBillingType::Apac->value], ['status' => SusBillingStatus::Draft->value, 'metadata' => ['seeded' => true]]);
        $item = $billing->items()->firstOrCreate(['patient_id' => $patient->id, 'procedure_code' => $a->procedure_code, 'reference_type' => SusApac::class, 'reference_id' => $a->id], ['quantity' => 1, 'amount' => 0, 'status' => SusApacItemStatus::Pending->value, 'metadata' => ['seeded' => true]]);
        SusGloss::query()->firstOrCreate(['unit_id' => $unit->id, 'billing_item_id' => $item->id, 'gloss_type' => SusGlossType::MissingData->value], ['patient_id' => $patient->id, 'severity' => SusGlossSeverity::Low->value, 'reason' => 'Glosa controlada para demonstração e revisão operacional.', 'amount' => 0, 'detected_at' => now(), 'status' => SusGlossStatus::Open->value, 'metadata' => ['seeded' => true]]);
    }
}
