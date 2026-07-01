<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Pharmacy\Enums\PharmacyDispensationItemStatus;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Pharmacy\Models\PharmacyDispensationItem;
use Illuminate\Http\Request;

class PharmacyDispensationItemService
{
    public function __construct(private readonly AuditLogger $audit, private readonly PharmacyStockIntegrationService $stock) {}

    public function add(PharmacyDispensation $d, array $data, User $actor, ?Request $request = null): PharmacyDispensationItem
    {
        $item = $d->items()->create($data + ['unit_id' => $d->unit_id, 'status' => PharmacyDispensationItemStatus::Pending->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('pharmacy.dispensation_item_added', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    public function separate(PharmacyDispensationItem $item, ?int $batchId, User $actor, ?Request $request = null): PharmacyDispensationItem
    {
        $item->forceFill(['batch_id' => $batchId ?: $item->batch_id, 'status' => PharmacyDispensationItemStatus::Separated->value, 'updated_by' => $actor->id])->save();
        $this->audit->info('pharmacy.lot_selected', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    public function dispense(PharmacyDispensationItem $item, User $actor, ?Request $request = null): PharmacyDispensationItem
    {
        $this->stock->dispense($item, $actor, $request);
        $item->forceFill(['status' => PharmacyDispensationItemStatus::Dispensed->value, 'updated_by' => $actor->id])->save();
        $this->audit->success('pharmacy.item_dispensed', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    public function return(PharmacyDispensationItem $item, float $quantity, User $actor, ?Request $request = null): PharmacyDispensationItem
    {
        $this->stock->return($item, $quantity, $actor, $request);
        $item->increment('returned_quantity', $quantity);
        $item->forceFill(['status' => PharmacyDispensationItemStatus::Returned->value, 'updated_by' => $actor->id])->save();
        $this->audit->info('pharmacy.item_returned', $item, $this->meta($item) + ['quantity' => $quantity], $request);

        return $item->refresh();
    }

    public function waste(PharmacyDispensationItem $item, float $quantity, string $reason, User $actor, ?Request $request = null): PharmacyDispensationItem
    {
        $this->stock->waste($item, $quantity, $reason, $actor, $request);
        $item->increment('wasted_quantity', $quantity);
        $item->forceFill(['status' => PharmacyDispensationItemStatus::Wasted->value, 'updated_by' => $actor->id])->save();
        $this->audit->warning('pharmacy.item_wasted', $item, $this->meta($item) + ['quantity' => $quantity], $request);

        return $item->refresh();
    }

    private function meta(PharmacyDispensationItem $item): array
    {
        return ['dispensation_id' => $item->dispensation_id, 'inventory_item_id' => $item->inventory_item_id, 'batch_id' => $item->batch_id, 'quantity' => (float) $item->quantity, 'unit_id' => $item->unit_id];
    }
}
