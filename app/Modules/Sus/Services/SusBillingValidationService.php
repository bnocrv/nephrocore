<?php

namespace App\Modules\Sus\Services;

use App\Modules\Sus\Enums\SusApacItemStatus;
use App\Modules\Sus\Enums\SusGlossSeverity;
use App\Modules\Sus\Enums\SusGlossType;
use App\Modules\Sus\Models\SusBilling;

class SusBillingValidationService
{
    public function __construct(private readonly SusGlossService $glosses, private readonly SusProcedureService $procedures) {}

    public function validate(SusBilling $billing): array
    {
        $valid = 0;
        $invalid = 0;
        foreach ($billing->items()->get() as $item) {
            $reason = null;
            $type = null;
            if (! $this->procedures->isValid($item->procedure_code)) {
                $reason = 'Código de procedimento SUS inválido.';
                $type = SusGlossType::InvalidProcedure;
            } elseif (! $item->patient_id) {
                $reason = 'Produção sem paciente vinculado.';
                $type = SusGlossType::MissingData;
            } elseif ($billing->items()->where('patient_id', $item->patient_id)->where('procedure_code', $item->procedure_code)->where('reference_type', $item->reference_type)->where('reference_id', $item->reference_id)->whereKeyNot($item->id)->exists()) {
                $reason = 'Procedimento duplicado na consolidação.';
                $type = SusGlossType::DuplicateProcedure;
            }if ($reason) {
                $item->update(['status' => SusApacItemStatus::Rejected->value]);
                $this->glosses->detect($item, $type, SusGlossSeverity::High, $reason);
                $invalid++;
            } else {
                $item->update(['status' => SusApacItemStatus::Approved->value]);
                $valid++;
            }
        }

        return compact('valid', 'invalid');
    }
}
