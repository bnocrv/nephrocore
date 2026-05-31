<?php

namespace App\Modules\Compliance\Services;

use App\Modules\Compliance\Contracts\DigitalSignatureDriver;

class DigitalSignatureManager
{
    public function driver(?string $provider = null): DigitalSignatureDriver
    {
        return match ($provider) {
            default => app(InternalStubDigitalSignatureDriver::class),
        };
    }
}
