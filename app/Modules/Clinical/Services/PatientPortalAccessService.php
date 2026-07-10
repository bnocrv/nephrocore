<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Enums\PatientDocumentConfidentiality;
use App\Modules\Clinical\Enums\PatientDocumentStatus;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Clinical\Models\PatientPortalAccount;
use App\Modules\Clinical\Models\PatientTimelineEvent;

class PatientPortalAccessService
{
    public function canSeeDocument(PatientPortalAccount $account, PatientDocument $document): bool
    {
        return $account->isActive()
            && (int) $document->patient_id === (int) $account->patient_id
            && (int) $document->unit_id === (int) $account->unit_id
            && $document->active
            && $document->status === PatientDocumentStatus::Approved->value
            && $document->confidentiality_level === PatientDocumentConfidentiality::Normal->value
            && $document->patient_visible
            && ($document->patient_visible_from === null || $document->patient_visible_from->lte(now()))
            && ($document->patient_visible_until === null || $document->patient_visible_until->gte(now()));
    }

    public function canSeeTimelineEvent(PatientPortalAccount $account, PatientTimelineEvent $event): bool
    {
        return $account->isActive()
            && (int) $event->patient_id === (int) $account->patient_id
            && (int) $event->unit_id === (int) $account->unit_id
            && $event->patient_visible
            && $event->visibility !== 'confidential'
            && ($event->patient_visible_from === null || $event->patient_visible_from->lte(now()))
            && ($event->patient_visible_until === null || $event->patient_visible_until->gte(now()));
    }
}
