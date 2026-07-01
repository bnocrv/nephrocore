<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingGuideItemStatus;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;
use App\Modules\InsuranceBilling\Models\InsuranceBillingGuideItem;
use Illuminate\Validation\ValidationException;

class InsuranceBillingGuideItemService
{
    public function add(InsuranceBillingGuide $g, array $data, User $actor): InsuranceBillingGuideItem
    {
        if ((float) ($data['quantity'] ?? 1) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Quantidade deve ser positiva.']);
        }$data['total_amount'] = round((float) ($data['quantity'] ?? 1) * (float) ($data['unit_amount'] ?? 0), 2);
        $item = $g->items()->create($data + ['unit_id' => $g->unit_id, 'status' => InsuranceBillingGuideItemStatus::Pending->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->totals($g);

        return $item;
    }

    public function totals(InsuranceBillingGuide $g): void
    {
        $g->forceFill(['total_amount' => $g->items()->where('status', '!=', 'cancelled')->sum('total_amount')])->save();
        $g->batch && app(InsuranceBillingBatchService::class)->totals($g->batch);
    }
}
