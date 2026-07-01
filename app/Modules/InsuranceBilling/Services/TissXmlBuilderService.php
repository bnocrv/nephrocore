<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use SimpleXMLElement;

class TissXmlBuilderService
{
    public function build(InsuranceBillingBatch $b): string
    {
        $b->loadMissing(['provider', 'plan', 'tissVersion', 'guides.patient', 'guides.provider', 'guides.plan', 'guides.items']);

        $x = new SimpleXMLElement('<nephrocoreTissPrepared/>');
        $x->addAttribute('officialSchema', 'false');
        $x->addAttribute('builderVersion', '2');
        $x->addAttribute('reference', 'ANS TISS XML communication/content structure');
        $x->addChild('tissVersion', $b->tissVersion?->code ?? 'internal');
        $x->addChild('schemaVersion', $b->tissVersion?->schema_version ?? 'prepared');
        $x->addChild('batchNumber', $b->batch_number);
        $x->addChild('competence', str_pad((string) $b->competence_month, 2, '0', STR_PAD_LEFT).'/'.$b->competence_year);
        $provider = $x->addChild('provider');
        $provider->addChild('id', (string) $b->insurance_provider_id);
        $provider->addChild('name', $b->provider?->name ?? 'Operadora');
        $guides = $x->addChild('guides');
        foreach ($b->guides as $g) {
            $gx = $guides->addChild('guide');
            $gx->addChild('number', $g->guide_number);
            $gx->addChild('type', $g->guide_type->value);
            $gx->addChild('patientId', (string) $g->patient_id);
            $gx->addChild('patientName', $g->patient?->display_name ?? $g->patient?->full_name ?? '');
            $gx->addChild('serviceDate', optional($g->service_date)->format('Y-m-d'));
            $gx->addChild('authorization', $g->authorization_id ?? '');
            $gx->addChild('totalAmount', (string) $g->total_amount);
            $items = $gx->addChild('items');
            foreach ($g->items as $i) {
                $ix = $items->addChild('item');
                $ix->addChild('procedureCode', $i->procedure_code);
                $ix->addChild('procedureName', $i->procedure_name ?? '');
                $ix->addChild('procedureTable', $i->procedure_table ?? 'TUSS');
                $ix->addChild('quantity', (string) $i->quantity);
                $ix->addChild('unitAmount', (string) $i->unit_amount);
                $ix->addChild('totalAmount', (string) $i->total_amount);
                $ix->addChild('executionDate', optional($i->execution_date)->format('Y-m-d'));
            }
        }

        return $x->asXML();
    }
}
