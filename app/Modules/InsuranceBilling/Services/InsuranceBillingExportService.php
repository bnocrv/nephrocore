<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingBatchStatus;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingExportStatus;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingExportType;
use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use App\Modules\InsuranceBilling\Models\InsuranceBillingExport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class InsuranceBillingExportService
{
    public function __construct(private readonly TissXmlBuilderService $xml, private readonly AuditLogger $audit) {}

    public function xml(InsuranceBillingBatch $b, User $actor): InsuranceBillingExport
    {
        if ($b->status !== InsuranceBillingBatchStatus::Validated) {
            throw ValidationException::withMessages(['status' => 'Lote deve estar validado.']);
        }
        $content = $this->xml->build($b);
        $path = 'exports/insurance-billing/'.$b->uuid.'.xml';
        Storage::disk('local')->put($path, $content);
        $manifest = [
            'format' => 'tiss_prepared_xml',
            'official_schema' => false,
            'homologation_required' => true,
            'ans_reference' => 'Padrão TISS - componente de conteúdo/estrutura e comunicação em XML',
            'batch_id' => $b->id,
            'batch_number' => $b->batch_number,
            'tiss_version' => $b->tissVersion?->code,
            'generated_at' => now()->toIso8601String(),
            'checksum' => hash('sha256', $content),
        ];
        Storage::disk('local')->put('exports/insurance-billing/'.$b->uuid.'.manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $e = $b->exports()->create(['unit_id' => $b->unit_id, 'tiss_version_id' => $b->tiss_version_id, 'export_number' => 'EXP-'.now()->format('YmdHis'), 'export_type' => InsuranceBillingExportType::XmlTissPrepared->value, 'status' => InsuranceBillingExportStatus::Generated->value, 'file_path' => $path, 'checksum' => $manifest['checksum'], 'generated_at' => now(), 'generated_by' => $actor->id, 'metadata' => $manifest]);
        $b->update(['status' => InsuranceBillingBatchStatus::Generated->value, 'generated_at' => now()]);
        $this->audit->info('insurance_billing.xml_generated', $e, ['batch_id' => $b->id, 'unit_id' => $b->unit_id]);

        return $e;
    }
}
