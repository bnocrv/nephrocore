<?php

namespace App\Modules\Compliance\Services;

use App\Models\User;
use App\Modules\Compliance\Contracts\DigitalSignatureDriver;
use App\Modules\Compliance\Enums\DigitalSignatureProvider;
use App\Modules\Compliance\Models\DigitalSignatureRequest;

class InternalStubDigitalSignatureDriver implements DigitalSignatureDriver
{
    public function sign(DigitalSignatureRequest $signatureRequest, string $documentPayload, User $signer, array $options = []): array
    {
        $documentHash = hash('sha256', $documentPayload);
        $signatureHash = hash_hmac('sha256', $documentHash.'|'.$signer->id.'|'.$signatureRequest->request_number, config('app.key', 'nephrocore'));

        return [
            'document_hash' => $documentHash,
            'signature_hash' => $signatureHash,
            'signature_provider' => DigitalSignatureProvider::InternalStub->value,
            'signature_algorithm' => 'HMAC-SHA256-STUB',
            'certificate_subject' => $options['certificate_subject'] ?? $signer->full_name,
            'certificate_issuer' => $options['certificate_issuer'] ?? 'NephroCore Internal Stub',
            'certificate_serial' => $options['certificate_serial'] ?? 'STUB-'.$signatureRequest->uuid,
            'certificate_valid_from' => now()->subDay(),
            'certificate_valid_until' => now()->addYear(),
        ];
    }

    public function validate(DigitalSignatureRequest $signatureRequest, string $documentPayload): array
    {
        $documentHash = hash('sha256', $documentPayload);

        return [
            'valid' => hash_equals((string) $signatureRequest->document_hash, $documentHash),
            'message' => hash_equals((string) $signatureRequest->document_hash, $documentHash)
                ? 'Manifesto íntegro para assinatura preparada.'
                : 'Hash do documento diverge do manifesto.',
        ];
    }
}
