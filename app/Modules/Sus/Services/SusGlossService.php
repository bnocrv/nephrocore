<?php

namespace App\Modules\Sus\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Sus\Enums\SusGlossSeverity;
use App\Modules\Sus\Enums\SusGlossStatus;
use App\Modules\Sus\Enums\SusGlossType;
use App\Modules\Sus\Models\SusBillingItem;
use App\Modules\Sus\Models\SusGloss;
use Illuminate\Http\Request;

class SusGlossService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function detect(?SusBillingItem $item, SusGlossType $type, SusGlossSeverity $severity, string $reason, array $metadata = [], ?Request $request = null): SusGloss
    {
        $unitId = $item?->billing?->unit_id ?? $metadata['unit_id'] ?? session('current_unit_id');
        $gloss = SusGloss::query()->create([
            'unit_id' => $unitId,
            'billing_item_id' => $item?->id,
            'patient_id' => $item?->patient_id ?? $metadata['patient_id'] ?? null,
            'gloss_type' => $type->value,
            'severity' => $severity->value,
            'reason' => $reason,
            'amount' => $item?->amount ?? $metadata['amount'] ?? null,
            'detected_at' => now(),
            'status' => SusGlossStatus::Open->value,
            'metadata' => $metadata,
        ]);
        $this->audit->warning('sus.gloss_detected', $gloss, $this->meta($gloss) + $metadata, $request);

        if ($severity === SusGlossSeverity::Critical || $type === SusGlossType::InconsistentProduction) {
            $this->notifications->notifyPermission('sus_glosses.view', [
                'title' => $severity === SusGlossSeverity::Critical ? 'Glosa SUS crítica' : 'Produção SUS inconsistente',
                'message' => $reason,
                'category' => 'financial',
                'severity' => $severity === SusGlossSeverity::Critical ? 'critical' : 'warning',
                'unit_id' => $unitId,
                'metadata' => $this->meta($gloss),
            ]);
        }

        return $gloss;
    }

    public function resolve(SusGloss $gloss, User $actor, string $resolution, ?Request $request = null): SusGloss
    {
        $gloss->forceFill(['status' => SusGlossStatus::Resolved->value, 'resolved_at' => now(), 'resolved_by' => $actor->id, 'metadata' => array_merge($gloss->metadata ?? [], ['resolution' => $resolution])])->save();
        $this->audit->info('sus.gloss_resolved', $gloss, $this->meta($gloss), $request);

        return $gloss->refresh();
    }

    private function meta(SusGloss $gloss): array
    {
        return ['gloss_id' => $gloss->id, 'billing_item_id' => $gloss->billing_item_id, 'patient_id' => $gloss->patient_id, 'unit_id' => $gloss->unit_id, 'amount' => $gloss->amount];
    }
}
