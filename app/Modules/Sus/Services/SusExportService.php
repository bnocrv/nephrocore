<?php

namespace App\Modules\Sus\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Sus\Enums\SusApacItemStatus;
use App\Modules\Sus\Enums\SusBillingStatus;
use App\Modules\Sus\Models\SusBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SusExportService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SusProcedureService $procedures,
        private readonly NotificationService $notifications,
    ) {}

    public function export(SusBilling $billing, User $actor, ?Request $request = null): string
    {
        if ($billing->status !== SusBillingStatus::Validated) {
            throw ValidationException::withMessages(['status' => 'Somente faturamento validado pode ser exportado.']);
        }

        $items = $billing->items()->where('status', SusApacItemStatus::Approved->value)->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Exportação exige itens validados.']);
        }

        $payload = [
            'format' => 'prepared_sus_export_v1',
            'official_layout' => false,
            'billing_id' => $billing->id,
            'competency' => $billing->competency->reference,
            'type' => $billing->billing_type->value,
            'generated_at' => now()->toIso8601String(),
            'items' => $items->map(fn ($item): array => $this->procedures->exportRecord($item->toArray()) + [
                'patient_id' => $item->patient_id,
                'reference_type' => $item->reference_type,
                'reference_id' => $item->reference_id,
            ])->values()->all(),
        ];
        $path = 'exports/sus/'.$billing->uuid.'.json';
        Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $items->each->update(['status' => SusApacItemStatus::Exported->value]);
        $billing->forceFill([
            'status' => SusBillingStatus::Exported->value,
            'exported_at' => now(),
            'exported_by' => $actor->id,
            'metadata' => array_merge($billing->metadata ?? [], ['export_path' => $path, 'official_layout' => false]),
        ])->save();
        $metadata = ['billing_id' => $billing->id, 'competency_id' => $billing->competency_id, 'unit_id' => $billing->unit_id, 'path' => $path];
        $this->audit->info('sus.billing_exported', $billing, $metadata, $request);
        $this->notifications->notifyPermission('sus_billings.view', [
            'title' => 'Exportação SUS concluída',
            'message' => 'Competência '.$billing->competency->reference.' exportada para processamento preparado.',
            'category' => 'financial',
            'severity' => 'info',
            'unit_id' => $billing->unit_id,
            'metadata' => $metadata,
        ]);

        return $path;
    }
}
