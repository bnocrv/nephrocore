<?php

namespace App\Modules\Consumptions\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Consumptions\Models\PatientConsumptionProtocol;
use App\Modules\Consumptions\Models\PatientConsumptionProtocolItem;
use Illuminate\Http\Request;

class PatientConsumptionProtocolService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): PatientConsumptionProtocol
    {
        $protocol = PatientConsumptionProtocol::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        foreach ($data['items'] ?? [] as $item) {
            PatientConsumptionProtocolItem::query()->create($item + ['protocol_id' => $protocol->id]);
        }
        $this->audit->info('patient_consumptions.protocol_created', $protocol, ['protocol_id' => $protocol->id, 'unit_id' => $protocol->unit_id], $request);

        return $protocol->refresh()->load('items.inventoryItem');
    }

    public function update(PatientConsumptionProtocol $protocol, array $data, User $actor, ?Request $request = null): PatientConsumptionProtocol
    {
        $protocol->fill($data + ['updated_by' => $actor->id])->save();
        if (array_key_exists('items', $data)) {
            $protocol->items()->delete();
            foreach ($data['items'] ?? [] as $item) {
                PatientConsumptionProtocolItem::query()->create($item + ['protocol_id' => $protocol->id]);
            }
        }
        $this->audit->info('patient_consumptions.protocol_updated', $protocol, ['protocol_id' => $protocol->id, 'unit_id' => $protocol->unit_id], $request);

        return $protocol->refresh()->load('items.inventoryItem');
    }
}
