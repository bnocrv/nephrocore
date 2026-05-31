<?php

namespace App\Modules\Clinical\Enums;

enum PreferredContactMethod: string
{
    case Phone = 'phone';
    case Mobile = 'mobile';
    case Whatsapp = 'whatsapp';
    case Email = 'email';
    case InPerson = 'in_person';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Telefone',
            self::Mobile => 'Celular',
            self::Whatsapp => 'WhatsApp',
            self::Email => 'Email',
            self::InPerson => 'Presencial',
        };
    }
}
