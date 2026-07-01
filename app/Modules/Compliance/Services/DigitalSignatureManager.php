<?php

namespace App\Modules\Compliance\Services;

use App\Modules\Compliance\Contracts\DigitalSignatureDriver;
use App\Modules\Compliance\Enums\DigitalSignatureProvider;

class DigitalSignatureManager
{
    public function driver(?string $provider = null): DigitalSignatureDriver
    {
        return match ($provider) {
            DigitalSignatureProvider::LocalCertificate->value => app(LocalCertificateDigitalSignatureDriver::class),
            default => app(InternalStubDigitalSignatureDriver::class),
        };
    }
}
