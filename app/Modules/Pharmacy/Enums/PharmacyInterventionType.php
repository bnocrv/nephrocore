<?php

namespace App\Modules\Pharmacy\Enums;

enum PharmacyInterventionType: string
{
    case Allergy = 'allergy';
    case Interaction = 'interaction';
    case Dosage = 'dosage';
    case Duplication = 'duplication';
    case Contraindication = 'contraindication';
    case Adjustment = 'adjustment';
    case StockUnavailable = 'stock_unavailable';
    case Clarification = 'clarification';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Allergy => 'Alergia',self::Interaction => 'Interação',self::Dosage => 'Dose',self::Duplication => 'Duplicidade',self::Contraindication => 'Contraindicação',self::Adjustment => 'Ajuste',self::StockUnavailable => 'Estoque indisponível',self::Clarification => 'Esclarecimento',self::Other => 'Outra'
        };
    }
}
