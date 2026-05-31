<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;

class PatientPortalTimelineService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function query(PatientPortalAccount $account)
    {
        return PatientTimelineEvent::query()->where('patient_id', $account->patient_id)->where('unit_id', $account->unit_id)->patientVisible()->latestFirst();
    }

    public function auditView(PatientPortalAccount $account, Request $request): void
    {
        $this->auditLogger->log(['event' => 'patient_portal.timeline_viewed', 'auditable' => $account, 'metadata' => [
            'patient_id' => $account->patient_id,
            'portal_account_id' => $account->id,
            'unit_id' => $account->unit_id,
        ], 'request' => $request, 'user_id' => null]);
    }
}
