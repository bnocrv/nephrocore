<?php

namespace App\Modules\Consumptions\Services;

use App\Modules\Consumptions\Enums\PatientConsumptionContext;
use App\Modules\Consumptions\Enums\PatientConsumptionItemStatus;
use App\Modules\Consumptions\Enums\PatientConsumptionStatus;
use App\Modules\Consumptions\Models\PatientConsumption;
use App\Modules\Consumptions\Models\PatientConsumptionItem;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryStockService;
use Illuminate\Validation\ValidationException;

class PatientConsumptionValidationService
{
    public function __construct(private readonly InventoryStockService $stock) {}

    public function validateConsumptionPayload(array $data): void
    {
        if (($data['consumption_context'] ?? null) === PatientConsumptionContext::HemodialysisSession->value && blank($data['hemodialysis_session_id'] ?? null)) {
            throw ValidationException::withMessages(['hemodialysis_session_id' => 'Consumo HD exige sessão vinculada.']);
        }
    }

    public function assertCanConfirm(PatientConsumption $consumption): void
    {
        if ($consumption->status === PatientConsumptionStatus::Cancelled) {
            throw ValidationException::withMessages(['status' => 'Consumo cancelado não pode ser confirmado.']);
        }

        if ($consumption->items()->count() === 0) {
            throw ValidationException::withMessages(['items' => 'Consumo exige ao menos um item.']);
        }
    }

    public function assertItemHasStock(InventoryItem $item, float $quantity, int $unitId, ?int $batchId = null): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade deve ser maior que zero.']);
        }

        if ($batchId) {
            $batch = InventoryBatch::query()->findOrFail($batchId);
            $available = (float) $batch->quantity_available - (float) $batch->quantity_reserved;
            if ($batch->item_id !== $item->id || $batch->unit_id !== $unitId || $available < $quantity) {
                throw ValidationException::withMessages(['batch_id' => 'Lote informado não possui saldo suficiente para este item e unidade.']);
            }

            return;
        }

        if ($this->stock->availableBalance($item, $unitId) < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Saldo disponível insuficiente para consumo.']);
        }
    }

    public function assertCanReturn(PatientConsumptionItem $item, float $quantity): void
    {
        $available = (float) $item->quantity - (float) $item->returned_quantity - (float) $item->wasted_quantity;
        if ($item->status === PatientConsumptionItemStatus::Cancelled || $quantity <= 0 || $quantity > $available) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade de devolução inválida para o saldo consumido.']);
        }
    }

    public function assertCanWaste(PatientConsumptionItem $item, float $quantity, ?string $reason): void
    {
        $available = (float) $item->quantity - (float) $item->returned_quantity - (float) $item->wasted_quantity;
        if (blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Perda exige justificativa.']);
        }
        if ($quantity <= 0 || $quantity > $available) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade de perda inválida para o saldo consumido.']);
        }
    }
}
