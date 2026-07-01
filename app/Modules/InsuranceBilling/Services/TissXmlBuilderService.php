<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;

class TissXmlBuilderService
{
    public function build(InsuranceBillingBatch $b): string
    {
        $x = new \SimpleXMLElement('<nephrocoreTissPrepared/>');
        $x->addAttribute('officialSchema', 'false');
        $x->addAttribute('builderVersion', '1');
        $x->addChild('tissVersion', htmlspecialchars($b->tissVersion?->code ?? 'internal'));
        $x->addChild('batchNumber', $b->batch_number);
        $guides = $x->addChild('guides');
        foreach ($b->guides as $g) {
            $gx = $guides->addChild('guide');
            $gx->addChild('number', $g->guide_number);
            $gx->addChild('type', $g->guide_type->value);
            $gx->addChild('patientId', (string) $g->patient_id);
            $items = $gx->addChild('items');
            foreach ($g->items as $i) {
                $ix = $items->addChild('item');
                $ix->addChild('procedureCode', $i->procedure_code);
                $ix->addChild('quantity', (string) $i->quantity);
                $ix->addChild('totalAmount', (string) $i->total_amount);
            }
        }

return $x->asXML();
    }
}
