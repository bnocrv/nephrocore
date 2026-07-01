<?php

namespace App\Modules\Compliance\Enums;

enum DigitalSignatureProvider: string
{
    case InternalStub = 'internal_stub';
    case ExternalApi = 'external_api';
    case LocalCertificate = 'local_certificate';
    case FutureIcpProvider = 'future_icp_provider';

    public function label(): string
    {
        return match ($this) {
            self::InternalStub => 'Stub interno',
            self::ExternalApi => 'API externa',
            self::LocalCertificate => 'Certificado local',
            self::FutureIcpProvider => 'Provedor ICP futuro',
        };
    }
}
