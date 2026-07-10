<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;

class PatientPortalPreferenceService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function update(PatientPortalAccount $account, array $data, Request $request): PatientPortalAccount
    {
        $metadata = $account->metadata ?? [];
        $old = $metadata['lgpd_preferences'] ?? [];

        $preferences = [
            'email_notifications' => (bool) ($data['email_notifications'] ?? false),
            'sms_notifications' => (bool) ($data['sms_notifications'] ?? false),
            'whatsapp_notifications' => (bool) ($data['whatsapp_notifications'] ?? false),
            'share_documents_with_contacts' => (bool) ($data['share_documents_with_contacts'] ?? false),
            'allow_satisfaction_surveys' => (bool) ($data['allow_satisfaction_surveys'] ?? false),
            'data_correction_requested' => (bool) ($data['data_correction_requested'] ?? false),
            'data_export_requested' => (bool) ($data['data_export_requested'] ?? false),
            'restriction_request_notes' => trim((string) ($data['restriction_request_notes'] ?? '')),
            'updated_at' => now()->toIso8601String(),
        ];

        $account->forceFill([
            'metadata' => array_merge($metadata, ['lgpd_preferences' => $preferences]),
        ])->save();

        $this->auditLogger->log([
            'event' => 'patient_portal.lgpd_preferences_updated',
            'auditable' => $account,
            'old_values' => $old,
            'new_values' => $preferences,
            'metadata' => [
                'patient_id' => $account->patient_id,
                'portal_account_id' => $account->id,
                'unit_id' => $account->unit_id,
            ],
            'request' => $request,
            'user_id' => null,
        ]);

        return $account->refresh();
    }

    public function preferences(PatientPortalAccount $account): array
    {
        return array_merge([
            'email_notifications' => true,
            'sms_notifications' => false,
            'whatsapp_notifications' => false,
            'share_documents_with_contacts' => false,
            'allow_satisfaction_surveys' => false,
            'data_correction_requested' => false,
            'data_export_requested' => false,
            'restriction_request_notes' => '',
            'updated_at' => null,
        ], $account->metadata['lgpd_preferences'] ?? []);
    }
}
