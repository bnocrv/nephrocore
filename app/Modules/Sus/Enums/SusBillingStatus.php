<?php

namespace App\Modules\Sus\Enums;

enum SusBillingStatus: string
{
    case Draft = 'draft';
    case Processing = 'processing';
    case Validated = 'validated';
    case Exported = 'exported';
    case Accepted = 'accepted';
    case PartiallyGlossed = 'partially_glossed';
    case Glossed = 'glossed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',self::Processing => 'Em processamento',self::Validated => 'Validado',self::Exported => 'Exportado',self::Accepted => 'Aceito',self::PartiallyGlossed => 'Parcialmente glosado',self::Glossed => 'Glosado',self::Cancelled => 'Cancelado'
        };
    }
}
