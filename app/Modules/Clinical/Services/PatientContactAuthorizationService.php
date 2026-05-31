<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientContact;

class PatientContactAuthorizationService
{
    public function canReceiveClinicalInfo(PatientContact $contact): bool
    {
        return $contact->active && $contact->contact_allowed && $contact->can_receive_clinical_info;
    }

    public function canReceiveFinancialInfo(PatientContact $contact): bool
    {
        return $contact->active && $contact->contact_allowed && $contact->can_receive_financial_info;
    }

    public function canPickupDocuments(PatientContact $contact): bool
    {
        return $contact->active && $contact->contact_allowed && $contact->can_pickup_documents;
    }

    public function canAuthorizeProcedures(PatientContact $contact): bool
    {
        return $contact->active && $contact->contact_allowed && $contact->can_authorize_procedures;
    }

    public function summary(PatientContact $contact): array
    {
        return [
            'clinical' => $this->canReceiveClinicalInfo($contact),
            'financial' => $this->canReceiveFinancialInfo($contact),
            'documents' => $this->canPickupDocuments($contact),
            'procedures' => $this->canAuthorizeProcedures($contact),
            'label' => $contact->authorization_summary,
        ];
    }
}
