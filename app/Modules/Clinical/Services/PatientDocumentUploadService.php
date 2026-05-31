<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientDocumentVersion;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PatientDocumentUploadService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function upload(PatientDocument $document, UploadedFile $file, User $actor, ?string $notes = null, ?Request $request = null): PatientDocumentVersion
    {
        $this->validateFile($file);

        return DB::transaction(function () use ($document, $file, $actor, $notes, $request): PatientDocumentVersion {
            $versionNumber = ((int) $document->versions()->max('version_number')) + 1;
            $extension = strtolower($file->getClientOriginalExtension());
            $storedName = Str::uuid().'.'.$extension;
            $directory = "patient-documents/{$document->unit_id}/{$document->patient->uuid}/{$document->uuid}/v{$versionNumber}";
            $path = $file->storeAs($directory, $storedName, 'local');
            $absolutePath = Storage::disk('local')->path($path);

            $version = PatientDocumentVersion::query()->create([
                'patient_document_id' => $document->id,
                'version_number' => $versionNumber,
                'original_name' => $this->safeOriginalName($file),
                'stored_name' => $storedName,
                'disk' => 'local',
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'extension' => $extension,
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', $absolutePath),
                'uploaded_by' => $actor->id,
                'uploaded_at' => now(),
                'notes' => $notes,
                'metadata' => ['private_storage' => true],
            ]);

            $document->forceFill([
                'current_version_id' => $version->id,
                'updated_by' => $actor->id,
            ])->save();

            $this->auditLogger->success('patient_documents.version_uploaded', $document, [
                'patient_id' => $document->patient_id,
                'document_id' => $document->id,
                'version_id' => $version->id,
                'category_id' => $document->category_id,
                'unit_id' => $document->unit_id,
                'file_checksum' => $version->checksum,
                'confidentiality_level' => $document->confidentiality_level,
            ], $request);

            return $version;
        });
    }

    public function validateFile(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        abort_unless(in_array($extension, self::ALLOWED_EXTENSIONS, true), 422, 'Tipo de arquivo não permitido.');
        abort_if(in_array($extension, ['exe', 'sh', 'bat', 'php', 'js', 'html'], true), 422, 'Arquivo potencialmente perigoso bloqueado.');
        abort_if($file->getSize() > 10 * 1024 * 1024, 422, 'Arquivo excede o limite de 10MB.');
    }

    private function safeOriginalName(UploadedFile $file): string
    {
        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->getClientOriginalExtension());

        return Str::slug(Str::limit($name, 80, '')).'.'.$extension;
    }
}
