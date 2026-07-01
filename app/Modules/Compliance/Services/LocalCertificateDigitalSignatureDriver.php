<?php

namespace App\Modules\Compliance\Services;

use App\Models\User;
use App\Modules\Compliance\Contracts\DigitalSignatureDriver;
use App\Modules\Compliance\Enums\DigitalSignatureProvider;
use App\Modules\Compliance\Models\DigitalSignatureRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class LocalCertificateDigitalSignatureDriver implements DigitalSignatureDriver
{
    public function sign(DigitalSignatureRequest $signatureRequest, string $documentPayload, User $signer, array $options = []): array
    {
        $certificate = $this->read((string) config('services.digital_signature.certificate_path'), 'certificate_path');
        $privateKey = $this->read((string) config('services.digital_signature.private_key_path'), 'private_key_path');
        $passphrase = (string) config('services.digital_signature.private_key_passphrase');
        $key = openssl_pkey_get_private($privateKey, $passphrase);

        if (! $key) {
            throw ValidationException::withMessages(['certificate' => 'Chave privada de assinatura inválida ou senha incorreta.']);
        }

        $signature = '';
        $ok = openssl_sign($documentPayload, $signature, $key, OPENSSL_ALGO_SHA256);
        if (! $ok) {
            throw ValidationException::withMessages(['certificate' => 'Falha ao assinar documento com certificado local.']);
        }

        $parsed = openssl_x509_parse($certificate) ?: [];
        $documentHash = hash('sha256', $documentPayload);

        return [
            'document_hash' => $documentHash,
            'signature_hash' => hash('sha256', $signature),
            'signature_provider' => DigitalSignatureProvider::LocalCertificate->value,
            'signature_algorithm' => 'RSA-SHA256',
            'certificate_subject' => $this->name($parsed['subject'] ?? []) ?: ($options['certificate_subject'] ?? $signer->full_name),
            'certificate_issuer' => $this->name($parsed['issuer'] ?? []) ?: ($options['certificate_issuer'] ?? null),
            'certificate_serial' => (string) ($parsed['serialNumberHex'] ?? $parsed['serialNumber'] ?? ''),
            'certificate_valid_from' => isset($parsed['validFrom_time_t']) ? date('Y-m-d H:i:s', $parsed['validFrom_time_t']) : null,
            'certificate_valid_until' => isset($parsed['validTo_time_t']) ? date('Y-m-d H:i:s', $parsed['validTo_time_t']) : null,
            'metadata' => array_merge($signatureRequest->metadata ?? [], [
                'local_certificate_signature' => [
                    'signature_base64' => base64_encode($signature),
                    'document_hash' => $documentHash,
                    'icp_brasil_candidate' => true,
                    'verifier_url' => config('services.digital_signature.verifier_url'),
                ],
            ]),
        ];
    }

    public function validate(DigitalSignatureRequest $signatureRequest, string $documentPayload): array
    {
        $certificate = $this->read((string) config('services.digital_signature.certificate_path'), 'certificate_path');
        $signature = base64_decode((string) data_get($signatureRequest->metadata, 'local_certificate_signature.signature_base64'), true);

        if (! $signature) {
            return ['valid' => false, 'message' => 'Assinatura local não encontrada no manifesto.'];
        }

        $result = openssl_verify($documentPayload, $signature, $certificate, OPENSSL_ALGO_SHA256);

        return [
            'valid' => $result === 1 && hash_equals((string) $signatureRequest->document_hash, hash('sha256', $documentPayload)),
            'message' => $result === 1 ? 'Assinatura criptográfica local íntegra.' : 'Assinatura criptográfica local inválida.',
        ];
    }

    private function read(string $path, string $field): string
    {
        if ($path === '' || ! File::exists($path)) {
            throw ValidationException::withMessages([$field => 'Arquivo de certificado/chave não configurado ou ausente.']);
        }

        return File::get($path);
    }

    private function name(array $parts): ?string
    {
        return collect($parts)->filter()->map(fn ($value, $key): string => $key.'='.$value)->implode(', ') ?: null;
    }
}
