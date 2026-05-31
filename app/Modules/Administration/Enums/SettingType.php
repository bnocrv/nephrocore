<?php

namespace App\Modules\Administration\Enums;

enum SettingType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Email = 'email';
    case Url = 'url';
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Color = 'color';
    case File = 'file';
    case Select = 'select';
    case Password = 'password';
    case Json = 'json';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Texto',
            self::Textarea => 'Texto longo',
            self::Email => 'E-mail',
            self::Url => 'URL',
            self::Boolean => 'Sim/Não',
            self::Integer => 'Número inteiro',
            self::Decimal => 'Número decimal',
            self::Color => 'Cor',
            self::File => 'Arquivo',
            self::Select => 'Lista',
            self::Password => 'Senha ou segredo',
            self::Json => 'JSON',
        };
    }
}
