<?php

namespace App\Modules\Compliance\Enums;

enum SignedDocumentValidationStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Invalid = 'invalid';
    case NotValidated = 'not_validated';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Valid => 'Válido',
            self::Invalid => 'Inválido',
            self::NotValidated => 'Não validado',
        };
    }
}
