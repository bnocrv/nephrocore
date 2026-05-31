<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Enums\InventoryMovementType;
use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InventoryConsumptionService
{
    public function __construct(private readonly InventoryMovementService $movements) {}

    public function consumeForSession(HemodialysisSession $session, InventoryItem $item, float $quantity, User $actor, array $data = [], ?Request $request = null)
    {
        if (! $session->patient_id) {
            throw ValidationException::withMessages(['hemodialysis_session_id' => 'Consumo por sessão HD exige paciente vinculado.']);
        }

        return $this->movements->exit($item, $data + ['quantity' => $quantity, 'unit_id' => $session->unit_id, 'patient_id' => $session->patient_id, 'hemodialysis_session_id' => $session->id, 'reference_type' => $session->getMorphClass(), 'reference_id' => $session->id, 'reason' => $data['reason'] ?? 'Consumo em sessão HD'], $actor, $request, InventoryMovementType::Consumption);
    }
}
