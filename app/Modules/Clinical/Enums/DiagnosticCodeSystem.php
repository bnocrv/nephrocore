<?php

namespace App\Modules\Clinical\Enums;

enum DiagnosticCodeSystem: string
{
    case Cid10 = 'cid10';
    case Ciap2 = 'ciap2';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Cid10 => 'CID-10',
            self::Ciap2 => 'CIAP-2',
            self::Custom => 'Customizado',
        };
    }
}
