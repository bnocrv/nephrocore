<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDocument;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Support\Facades\Schema;

class PatientDocumentPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_documents.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, PatientDocument $document): bool
    {
        return $user->hasPermission('patient_documents.view')
            && $this->sameUnit($user, $document->unit_id)
            && $this->canSeeConfidentiality($user, $document);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_documents.upload') && ! $user->hasRole('auditor') && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, PatientDocument $document): bool
    {
        return $user->hasPermission('patient_documents.update') && ! $user->hasRole('auditor') && $this->sameUnit($user, $document->unit_id);
    }

    public function download(User $user, PatientDocument $document): bool
    {
        return $user->hasPermission('patient_documents.download')
            && $this->sameUnit($user, $document->unit_id)
            && $this->canSeeConfidentiality($user, $document);
    }

    public function approve(User $user, PatientDocument $document): bool
    {
        if ($user->hasRole('nurse') && $document->confidentiality_level === 'sensitive') {
            return false;
        }

        return $user->hasPermission('patient_documents.approve') && $this->sameUnit($user, $document->unit_id);
    }

    public function reject(User $user, PatientDocument $document): bool
    {
        return $user->hasPermission('patient_documents.reject') && ! $user->hasRole('auditor') && $this->sameUnit($user, $document->unit_id);
    }

    public function archive(User $user, PatientDocument $document): bool
    {
        return $user->hasPermission('patient_documents.archive') && ! $user->hasRole('auditor') && $this->sameUnit($user, $document->unit_id);
    }

    private function canSeeConfidentiality(User $user, PatientDocument $document): bool
    {
        return $document->confidentiality_level !== 'sensitive' || $user->hasPermission('patient_documents.view_sensitive');
    }

    private function sameUnit(User $user, mixed $unitId): bool
    {
        if ($user->isMaster() || ! $unitId) {
            return true;
        }

        try {
            if (! Schema::hasTable('unit_user') || ! Schema::hasColumn('units', 'active')) {
                return (int) session('current_unit_id') === (int) $unitId || ! session('current_unit_id');
            }

            return (int) session('current_unit_id') === (int) $unitId
                || $user->activeUnits()->where('units.id', $unitId)->exists();
        } catch (\Throwable) {
            app(AuditLogger::class)->blocked('patient_documents.access_blocked', null, ['unit_id' => $unitId], request());

            return false;
        }
    }
}
