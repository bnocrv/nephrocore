<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\PatientPortalAccount;

class PatientPortalDashboardService
{
    public function __construct(
        private readonly PatientPortalDocumentService $documents,
        private readonly PatientPortalTimelineService $timeline,
        private readonly ClinicalProfileSummaryService $clinicalProfile,
    ) {}

    public function forAccount(PatientPortalAccount $account): array
    {
        $patient = $account->patient()->with('activeInsurances.provider', 'activeInsurances.plan', 'activeContacts')->first();

        return [
            'patient' => $patient,
            'account' => $account,
            'documents' => $this->documents->query($account)->latest()->limit(4)->get(),
            'documentCount' => $this->documents->query($account)->count(),
            'timeline' => $this->timeline->query($account)->limit(4)->get(),
            'insurance' => $patient?->activeInsurances()->with('provider', 'plan')->where('is_primary', true)->first() ?: $patient?->activeInsurances()->with('provider', 'plan')->first(),
            'clinicalProfile' => $patient ? $this->clinicalProfile->forPatient($patient) : null,
            'appointments' => collect(),
            'exams' => collect(),
            'notices' => collect([
                ['title' => 'Portal seguro', 'message' => 'Somente informações liberadas pela equipe aparecem aqui.'],
            ]),
        ];
    }
}
