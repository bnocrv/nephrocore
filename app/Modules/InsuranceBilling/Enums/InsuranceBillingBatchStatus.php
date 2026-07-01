<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceBillingBatchStatus: string
{
    case Draft = 'draft';
    case Validating = 'validating';
    case Validated = 'validated';
    case Generated = 'generated';
    case Submitted = 'submitted';
    case Processed = 'processed';
    case PartiallyGlossed = 'partially_glossed';
    case Glossed = 'glossed';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho', self::Validating => 'Validando', self::Validated => 'Validado', self::Generated => 'Gerado', self::Submitted => 'Enviado', self::Processed => 'Processado', self::PartiallyGlossed => 'Parcialmente glosado', self::Glossed => 'Glosado', self::Closed => 'Fechado', self::Cancelled => 'Cancelado',
        };
    }
}
