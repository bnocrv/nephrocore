<?php

namespace App\Modules\Compliance\Services;

use App\Models\User;
use App\Modules\Administration\Services\ProfessionalCapabilityService;
use App\Modules\Compliance\Enums\DigitalSignatureStatus;
use App\Modules\Compliance\Enums\DigitalSignatureType;
use App\Modules\Compliance\Enums\SignedDocumentValidationStatus;
use App\Modules\Compliance\Models\DigitalSignatureRequest;
use App\Modules\Compliance\Models\SignedDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DigitalSignatureService
{
    public const DIRECTORY = 'private/signed-documents';

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly DigitalSignatureManager $manager,
        private readonly SignableDocumentRenderer $renderer,
    ) {}

    public function prepare(Model $signable, array $data, User $actor, ?Request $request = null): DigitalSignatureRequest
    {
        $this->ensureNotSigned($signable);
        $context = $this->contextFrom($signable);

        return DB::transaction(function () use ($signable, $data, $actor, $request, $context): DigitalSignatureRequest {
            $signatureRequest = DigitalSignatureRequest::query()->create([
                'unit_id' => $context['unit_id'],
                'patient_id' => $context['patient_id'],
                'medical_record_id' => $context['medical_record_id'],
                'signable_type' => $signable->getMorphClass(),
                'signable_id' => $signable->getKey(),
                'request_number' => $data['request_number'] ?? $this->nextNumber($context['unit_id']),
                'signature_type' => $data['signature_type'] ?? DigitalSignatureType::InternalAttestation->value,
                'status' => DigitalSignatureStatus::Pending->value,
                'title' => $data['title'] ?? $this->renderer->titleFor($signable),
                'description' => $data['description'] ?? null,
                'requested_by' => $actor->id,
                'signer_id' => $data['signer_id'] ?? $actor->id,
                'requested_at' => now(),
                'expires_at' => $data['expires_at'] ?? now()->addDays(7),
                'metadata' => ['prepared_hash' => hash('sha256', $this->renderer->render($signable))],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogger->success('digital_signatures.prepared', $signatureRequest, $this->meta($signatureRequest), $request);

            return $signatureRequest->refresh();
        });
    }

    public function sign(DigitalSignatureRequest $signatureRequest, User $signer, array $options = [], ?Request $request = null): DigitalSignatureRequest
    {
        if ($signer->healthcareProfessional) {
            app(ProfessionalCapabilityService::class)->ensureCanSign($signer, (int) $signatureRequest->unit_id);
        }
        if ($signatureRequest->status !== DigitalSignatureStatus::Pending->value) {
            throw ValidationException::withMessages(['status' => 'Somente solicitações pendentes podem ser assinadas.']);
        }
        if ($signatureRequest->expires_at && $signatureRequest->expires_at->isPast()) {
            $signatureRequest->forceFill(['status' => DigitalSignatureStatus::Expired->value, 'updated_by' => $signer->id])->save();
            throw ValidationException::withMessages(['expires_at' => 'Solicitação de assinatura expirada.']);
        }

        return DB::transaction(function () use ($signatureRequest, $signer, $options, $request): DigitalSignatureRequest {
            $signable = $signatureRequest->signable;
            $payload = $this->renderer->render($signable);
            $evidence = $this->manager->driver($signatureRequest->signature_provider)->sign($signatureRequest, $payload, $signer, $options);

            $signatureRequest->forceFill($evidence + [
                'status' => DigitalSignatureStatus::Signed->value,
                'signer_id' => $signer->id,
                'signer_name' => $options['signer_name'] ?? $signer->full_name,
                'signer_document' => $options['signer_document'] ?? ($signer->cpf ?? null),
                'signer_email' => $options['signer_email'] ?? $signer->email,
                'signer_professional_license' => $options['signer_professional_license'] ?? ($signer->professional_license ?? null),
                'signed_at' => now(),
                'updated_by' => $signer->id,
            ])->save();

            $signedDocument = $this->storeSignedDocument($signatureRequest->refresh(), $payload, $signer);
            $this->markSignableAsSigned($signable, $signer, $signatureRequest, $signedDocument);
            $this->auditLogger->critical('digital_signatures.signed', $signatureRequest, $this->meta($signatureRequest) + ['signed_document_id' => $signedDocument->id], $request);

            return $signatureRequest->refresh();
        });
    }

    public function reject(DigitalSignatureRequest $signatureRequest, string $reason, User $actor, ?Request $request = null): DigitalSignatureRequest
    {
        $signatureRequest->forceFill(['status' => DigitalSignatureStatus::Rejected->value, 'rejection_reason' => $reason, 'rejected_at' => now(), 'updated_by' => $actor->id])->save();
        $this->auditLogger->warning('digital_signatures.rejected', $signatureRequest, $this->meta($signatureRequest), $request);

        return $signatureRequest->refresh();
    }

    public function cancel(DigitalSignatureRequest $signatureRequest, string $reason, User $actor, ?Request $request = null): DigitalSignatureRequest
    {
        $signatureRequest->forceFill(['status' => DigitalSignatureStatus::Cancelled->value, 'cancellation_reason' => $reason, 'cancelled_at' => now(), 'updated_by' => $actor->id])->save();
        $this->auditLogger->warning('digital_signatures.cancelled', $signatureRequest, $this->meta($signatureRequest), $request);

        return $signatureRequest->refresh();
    }

    public function validateSignedDocument(SignedDocument $signedDocument, ?Request $request = null): SignedDocument
    {
        $signatureRequest = $signedDocument->signatureRequest;
        $payload = Storage::disk($signedDocument->disk)->get($signedDocument->path);
        $result = $this->manager->driver($signatureRequest->signature_provider)->validate($signatureRequest, $payload);
        $signedDocument->forceFill([
            'validation_status' => $result['valid'] ? SignedDocumentValidationStatus::Valid->value : SignedDocumentValidationStatus::Invalid->value,
            'validated_at' => now(),
            'validation_message' => $result['message'],
        ])->save();
        $this->auditLogger->success('digital_signatures.validated', $signedDocument, ['signed_document_id' => $signedDocument->id, 'valid' => $result['valid']], $request);

        return $signedDocument->refresh();
    }

    public function isSigned(Model $signable): bool
    {
        if (Schema::hasColumn($signable->getTable(), 'is_signed') && (bool) $signable->getAttribute('is_signed')) {
            return true;
        }

        return DigitalSignatureRequest::query()
            ->where('signable_type', $signable->getMorphClass())
            ->where('signable_id', $signable->getKey())
            ->where('status', DigitalSignatureStatus::Signed->value)
            ->exists();
    }

    public function ensureNotSigned(Model $signable): void
    {
        if ($this->isSigned($signable)) {
            throw ValidationException::withMessages(['signature' => 'Registro assinado não pode ser alterado. Use correção formal ou novo registro.']);
        }
    }

    private function storeSignedDocument(DigitalSignatureRequest $signatureRequest, string $payload, User $signer): SignedDocument
    {
        $baseName = Str::slug($signatureRequest->request_number).'.json';
        $path = self::DIRECTORY.'/'.$signatureRequest->uuid.'/'.$baseName;
        Storage::disk('local')->put($path, $payload);

        $manifest = $this->manifest($signatureRequest);
        $manifestPath = self::DIRECTORY.'/'.$signatureRequest->uuid.'/manifest.json';
        Storage::disk('local')->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $absolute = Storage::disk('local')->path($path);
        $manifestAbsolute = Storage::disk('local')->path($manifestPath);

        return SignedDocument::query()->create([
            'unit_id' => $signatureRequest->unit_id,
            'patient_id' => $signatureRequest->patient_id,
            'medical_record_id' => $signatureRequest->medical_record_id,
            'digital_signature_request_id' => $signatureRequest->id,
            'original_name' => $signatureRequest->title.'.json',
            'signed_name' => $baseName,
            'disk' => 'local',
            'path' => $path,
            'mime_type' => 'application/json',
            'extension' => 'json',
            'size_bytes' => filesize($absolute),
            'checksum' => hash_file('sha256', $absolute),
            'manifest_path' => $manifestPath,
            'manifest_checksum' => hash_file('sha256', $manifestAbsolute),
            'validation_status' => SignedDocumentValidationStatus::Valid->value,
            'validated_at' => now(),
            'validation_message' => 'Assinatura preparada validada pelo driver interno.',
            'metadata' => ['driver' => $signatureRequest->signature_provider, 'real_icp_signature' => $signatureRequest->signature_provider === 'local_certificate', 'verifier_url' => config('services.digital_signature.verifier_url')],
            'created_by' => $signer->id,
        ]);
    }

    private function markSignableAsSigned(Model $signable, User $signer, DigitalSignatureRequest $signatureRequest, SignedDocument $signedDocument): void
    {
        $updates = [];
        foreach (['is_signed' => true, 'signed_at' => now(), 'signed_by' => $signer->id] as $column => $value) {
            if (Schema::hasColumn($signable->getTable(), $column)) {
                $updates[$column] = $value;
            }
        }
        $metadata = (array) ($signable->getAttribute('metadata') ?? []);
        $metadata['digital_signature'] = ['request_id' => $signatureRequest->id, 'signed_document_id' => $signedDocument->id, 'signature_hash' => $signatureRequest->signature_hash, 'signed_at' => now()->toIso8601String()];
        if (Schema::hasColumn($signable->getTable(), 'metadata')) {
            $updates['metadata'] = $metadata;
        }
        if ($updates !== []) {
            $signable->forceFill($updates)->save();
        }
    }

    private function contextFrom(Model $signable): array
    {
        $patient = $signable->patient ?? null;

        return [
            'unit_id' => $signable->unit_id ?? $patient?->unit_id,
            'patient_id' => $signable->patient_id ?? $patient?->id,
            'medical_record_id' => $signable->medical_record_id ?? null,
        ];
    }

    private function manifest(DigitalSignatureRequest $signatureRequest): array
    {
        return $signatureRequest->only(['request_number', 'signature_type', 'status', 'signer_id', 'signer_name', 'signer_document', 'document_hash', 'signature_hash', 'certificate_subject', 'certificate_issuer', 'certificate_serial', 'signature_provider', 'signature_algorithm', 'signed_at']) + ['generated_at' => now()->toIso8601String(), 'icp_brasil_real_signature' => $signatureRequest->signature_provider === 'local_certificate', 'verifier_url' => config('services.digital_signature.verifier_url')];
    }

    private function meta(DigitalSignatureRequest $signatureRequest): array
    {
        return ['signature_request_id' => $signatureRequest->id, 'patient_id' => $signatureRequest->patient_id, 'medical_record_id' => $signatureRequest->medical_record_id, 'unit_id' => $signatureRequest->unit_id, 'status' => $signatureRequest->status, 'signable_type' => $signatureRequest->signable_type, 'signable_id' => $signatureRequest->signable_id];
    }

    private function nextNumber(int|string|null $unitId): string
    {
        return 'SIG-'.now()->format('Ymd').'-'.str_pad((string) (DigitalSignatureRequest::query()->where('unit_id', $unitId)->withTrashed()->count() + 1), 5, '0', STR_PAD_LEFT);
    }
}
