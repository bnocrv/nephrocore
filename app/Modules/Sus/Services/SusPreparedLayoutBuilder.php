<?php

namespace App\Modules\Sus\Services;

use App\Modules\Sus\Models\SusBilling;
use App\Modules\Sus\Models\SusBillingItem;

class SusPreparedLayoutBuilder
{
    public function __construct(private readonly SusProcedureService $procedures) {}

    public function build(SusBilling $billing): string
    {
        $billing->loadMissing(['competency', 'items.patient']);
        $lines = [
            $this->line(['HDR', $billing->competency->reference, $billing->billing_type->value, $billing->items->count(), now()->format('YmdHis')]),
        ];

        foreach ($billing->items as $item) {
            $lines[] = $this->item($item);
        }

        $lines[] = $this->line(['TRL', $billing->items->count(), number_format((float) $billing->items->sum('amount'), 2, '.', '')]);

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private function item(SusBillingItem $item): string
    {
        $record = $this->procedures->exportRecord($item->toArray());

        return $this->line([
            'ITM',
            $item->patient?->registration_number ?? $item->patient_id,
            $record['procedure_code'],
            $record['quantity'],
            number_format((float) $record['amount'], 2, '.', ''),
            $item->reference_type ? class_basename($item->reference_type) : '',
            $item->reference_id,
        ]);
    }

    private function line(array $fields): string
    {
        return collect($fields)
            ->map(fn ($field): string => str_replace(['|', "\r", "\n"], ' ', trim((string) $field)))
            ->implode('|');
    }
}
