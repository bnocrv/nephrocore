<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceBillingGuideStatus: string
{
    case Draft = 'draft';
    case PendingAuthorization = 'pending_authorization';
    case Authorized = 'authorized';
    case ReadyToBill = 'ready_to_bill';
    case Billed = 'billed';
    case Paid = 'paid';
    case PartiallyGlossed = 'partially_glossed';
    case Glossed = 'glossed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho', self::PendingAuthorization => 'Pendente autorizacao', self::Authorized => 'Autorizada', self::ReadyToBill => 'Pronta para faturar', self::Billed => 'Faturada', self::Paid => 'Paga', self::PartiallyGlossed => 'Parcialmente glosada', self::Glossed => 'Glosada', self::Cancelled => 'Cancelada',
        };
    }
}
