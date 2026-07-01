<?php

namespace App\Modules\Compliance\Contracts;

use App\Models\User;
use App\Modules\Compliance\Models\DigitalSignatureRequest;

interface DigitalSignatureDriver
{
    public function sign(DigitalSignatureRequest $signatureRequest, string $documentPayload, User $signer, array $options = []): array;

    public function validate(DigitalSignatureRequest $signatureRequest, string $documentPayload): array;
}
