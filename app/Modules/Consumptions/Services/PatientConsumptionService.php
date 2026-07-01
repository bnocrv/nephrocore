<?php

namespace App\Modules\Consumptions\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Consumptions\Enums\PatientConsumptionStatus;
use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionProtocol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientConsumptionService
{
    public function __construct(
        private readonly PatientConsumptionValidationService $validation,
        private readonly PatientConsumptionItemService $items,
        private readonly PatientConsumptionTimelineService $timeline,
        private readonly AuditLogger $audit,
    ) {}

    public function create(array $data, User $actor, ?Request $request = null): PatientConsumption
    {
        $this->validation->validateConsumptionPayload($data);

        return DB::transaction(function () use ($data, $actor, $request): PatientConsumption {
            $consumption = PatientConsumption::query()->create([
                'unit_id' => $data['unit_id'] ?? session('current_unit_id'),
                'patient_id' => $data['patient_id'],
                'medical_record_id' => $data['medical_record_id'] ?? null,
                'hemodialysis_session_id' => $data['hemodialysis_session_id'] ?? null,
                'prescription_id' => $data['prescription_id'] ?? null,
                'procedure_type' => $data['procedure_type'] ?? null,
                'consumption_context' => $data['consumption_context'],
                'status' => $data['status'] ?? PatientConsumptionStatus::Draft->value,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'performed_by' => $data['performed_by'] ?? $actor->id,
                'notes' => $data['notes'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $this->items->create($consumption, $item, $actor, $request);
            }

            $this->audit->info('patient_consumptions.created', $consumption, $this->metadata($consumption), $request);
            $this->timeline->consumption($consumption, 'created', $actor, $request);

            return $consumption->refresh()->load('items');
        });
    }

    public function update(PatientConsumption $consumption, array $data, User $actor, ?Request $request = null): PatientConsumption
    {
        if ($consumption->status === PatientConsumptionStatus::Confirmed) {
            throw ValidationException::withMessages(['status' => 'Consumo confirmado não pode ser editado.']);
        }

        $consumption->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->info('patient_consumptions.updated', $consumption, $this->metadata($consumption), $request);

        return $consumption->refresh();
    }

    public function confirm(PatientConsumption $consumption, User $actor, ?Request $request = null): PatientConsumption
    {
        $this->validation->assertCanConfirm($consumption);

        return DB::transaction(function () use ($consumption, $actor, $request): PatientConsumption {
            foreach ($consumption->items()->with(['inventoryItem', 'batch'])->get() as $item) {
                $this->items->consume($item, $actor, $request);
            }

            $consumption->forceFill([
                'status' => PatientConsumptionStatus::Confirmed->value,
                'validated_by' => $actor->id,
                'updated_by' => $actor->id,
            ])->save();

            $this->audit->info('patient_consumptions.confirmed', $consumption, $this->metadata($consumption), $request);
            $this->timeline->consumption($consumption, 'confirmed', $actor, $request);

            return $consumption->refresh()->load(['items.inventoryItem', 'items.batch']);
        });
    }

    public function cancel(PatientConsumption $consumption, User $actor, ?string $reason = null, ?Request $request = null): PatientConsumption
    {
        return DB::transaction(function () use ($consumption, $actor, $reason, $request): PatientConsumption {
            if ($consumption->status === PatientConsumptionStatus::Confirmed) {
                foreach ($consumption->items as $item) {
                    $remaining = (float) $item->quantity - (float) $item->returned_quantity - (float) $item->wasted_quantity;
                    if ($remaining > 0) {
                        $this->items->return($item, $remaining, $actor, $request);
                    }
                }
            }

            $consumption->forceFill([
                'status' => PatientConsumptionStatus::Cancelled->value,
                'notes' => trim(($consumption->notes ? $consumption->notes."\n" : '').'Cancelamento: '.($reason ?: 'sem observação adicional')),
                'updated_by' => $actor->id,
            ])->save();

            $this->audit->warning('patient_consumptions.cancelled', $consumption, $this->metadata($consumption) + ['reason' => $reason], $request);
            $this->timeline->consumption($consumption, 'cancelled', $actor, $request, ['severity' => 'warning']);

            return $consumption->refresh();
        });
    }

    public function createFromProtocol(PatientConsumptionProtocol $protocol, array $data, User $actor, ?Request $request = null): PatientConsumption
    {
        $consumption = $this->create($data + ['metadata' => ['protocol_id' => $protocol->id]], $actor, $request);
        foreach ($protocol->items()->with('inventoryItem')->get() as $protocolItem) {
            $this->items->create($consumption, [
                'inventory_item_id' => $protocolItem->inventory_item_id,
                'quantity' => $protocolItem->default_quantity,
                'unit_of_measure' => $protocolItem->unit_of_measure,
                'consumption_type' => 'protocol',
                'metadata' => ['protocol_id' => $protocol->id, 'required' => $protocolItem->required],
            ], $actor, $request);
        }
        $this->timeline->consumption($consumption->refresh(), 'protocol', $actor, $request, ['protocol_id' => $protocol->id]);

        return $consumption->refresh()->load('items');
    }

    private function metadata(PatientConsumption $consumption): array
    {
        return ['patient_id' => $consumption->patient_id, 'session_id' => $consumption->hemodialysis_session_id, 'unit_id' => $consumption->unit_id, 'consumption_id' => $consumption->id];
    }
}
