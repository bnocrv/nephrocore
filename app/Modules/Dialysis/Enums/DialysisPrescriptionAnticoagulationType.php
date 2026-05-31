<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisPrescriptionAnticoagulationType: string
{
    case None = 'none';
    case UnfractionatedHeparin = 'unfractionated_heparin';
    case LowMolecularWeightHeparin = 'low_molecular_weight_heparin';
    case Citrate = 'citrate';
    case SalineFlush = 'saline_flush';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sem anticoagulação',
            self::UnfractionatedHeparin => 'Heparina não fracionada',
            self::LowMolecularWeightHeparin => 'Heparina de baixo peso molecular',
            self::Citrate => 'Citrato',
            self::SalineFlush => 'Lavagem com soro',
            self::Custom => 'Conduta personalizada',
        };
    }
}
