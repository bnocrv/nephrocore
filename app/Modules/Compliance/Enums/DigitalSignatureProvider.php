<?php

namespace App\Modules\Compliance\Enums;

enum DigitalSignatureProvider: string
{
    case InternalStub = 'internal_stub';
    case ExternalApi = 'external_api';
    case FutureIcpProvider = 'future_icp_provider';

    public function label(): string
    {
        return match ($this) {
            self::InternalStub => 'Stub interno',
            self::ExternalApi => 'API externa',
            self::FutureIcpProvider => 'Provedor ICP futuro',
        };
    }
}
