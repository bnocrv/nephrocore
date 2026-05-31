<?php

namespace App\Modules\Consumptions\Services;

use App\Models\User;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionItem;
use Illuminate\Http\Request;

class PatientConsumptionTimelineService
{
    public function __construct(private readonly PatientTimelineService $timeline) {}

    public function consumption(PatientConsumption $consumption, string $event, User $actor, ?Request $request = null, array $extra = []): void
    {
        $patient = $consumption->patient;
        if (! $patient) {
            return;
        }

        $titles = [
            'created' => 'Consumo clínico registrado',
            'confirmed' => 'Consumo clínico confirmado',
            'cancelled' => 'Consumo clínico cancelado',
            'protocol' => 'Protocolo de consumo preparado',
        ];

        $this->timeline->automatic($patient, [
            'event_type' => 'patient_consumption_'.$event,
            'category' => 'consumption',
            'title' => $titles[$event] ?? 'Evento de consumo clínico',
            'description' => $consumption->notes,
            'summary' => $consumption->items()->count().' item(ns) vinculados ao consumo.',
            'severity' => $extra['severity'] ?? 'info',
            'visibility' => 'restricted',
            'event_occurred_at' => $consumption->occurred_at ?? now(),
            'metadata' => ['consumption_id' => $consumption->id, 'session_id' => $consumption->hemodialysis_session_id, 'unit_id' => $consumption->unit_id] + $extra,
        ], $actor, $consumption, $request);
    }

    public function item(PatientConsumptionItem $item, string $event, User $actor, ?Request $request = null): void
    {
        $consumption = $item->consumption;
        if (! $consumption) {
            return;
        }

        $this->consumption($consumption, $event, $actor, $request, [
            'inventory_item_id' => $item->inventory_item_id,
            'batch_id' => $item->batch_id,
            'quantity' => $item->quantity,
            'severity' => $event === 'waste' ? 'warning' : 'info',
        ]);
    }
}
