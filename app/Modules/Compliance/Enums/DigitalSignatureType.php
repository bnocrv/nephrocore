<?php

namespace App\Modules\Compliance\Enums;

enum DigitalSignatureType: string
{
    case Electronic = 'electronic';
    case IcpBrasilA1 = 'icp_brasil_a1';
    case IcpBrasilA3 = 'icp_brasil_a3';
    case ExternalProvider = 'external_provider';
    case InternalAttestation = 'internal_attestation';

    public function label(): string
    {
        return match ($this) {
            self::Electronic => 'Assinatura eletrônica',
            self::IcpBrasilA1 => 'ICP-Brasil A1',
            self::IcpBrasilA3 => 'ICP-Brasil A3',
            self::ExternalProvider => 'Provedor externo',
            self::InternalAttestation => 'Atestação interna',
        };
    }
}
