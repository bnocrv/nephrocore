<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Consumptions\Enums\PatientConsumptionContext;
use App\Modules\Consumptions\Enums\PatientConsumptionProtocolType;
use App\Modules\Consumptions\Models\PatientConsumptionProtocol;
use App\Modules\Consumptions\Models\PatientConsumptionProtocolItem;
use App\Modules\Consumptions\Services\PatientConsumptionService;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Database\Seeder;

class PatientConsumptionSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()->first();
        $session = HemodialysisSession::query()->first();
        $patient = $session?->patient ?? Patient::query()->first();
        $items = InventoryItem::query()->active()->limit(8)->get();

        if (! $actor || ! $patient || $items->isEmpty()) {
            return;
        }

        $protocol = PatientConsumptionProtocol::query()->firstOrCreate(
            ['code' => 'HD-PADRAO', 'unit_id' => $patient->unit_id],
            [
                'name' => 'Kit padrão de sessão HD',
                'protocol_type' => PatientConsumptionProtocolType::HemodialysisStandard->value,
                'active' => true,
                'description' => 'Materiais usuais: agulha, linhas, dialisador, heparina, gaze, soro e clorexidina quando cadastrados.',
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]
        );

        foreach ($items->take(4) as $item) {
            PatientConsumptionProtocolItem::query()->firstOrCreate(
                ['protocol_id' => $protocol->id, 'inventory_item_id' => $item->id],
                ['default_quantity' => 1, 'unit_of_measure' => $item->unit_of_measure?->value ?? 'un', 'required' => true]
            );
        }

        app(PatientConsumptionService::class)->create([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'hemodialysis_session_id' => $session?->id,
            'consumption_context' => $session ? PatientConsumptionContext::HemodialysisSession->value : PatientConsumptionContext::MedicalProcedure->value,
            'occurred_at' => now(),
            'notes' => 'Consumo exemplo preparado por protocolo HD. A confirmação depende de saldo real disponível.',
            'items' => $items->take(2)->map(fn ($item) => [
                'inventory_item_id' => $item->id,
                'quantity' => 1,
                'unit_of_measure' => $item->unit_of_measure?->value ?? 'un',
                'consumption_type' => 'protocol',
            ])->all(),
        ], $actor);
    }
}
