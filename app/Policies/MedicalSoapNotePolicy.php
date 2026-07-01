<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Support\Facades\Schema;

class MedicalSoapNotePolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('soap_notes.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, MedicalSoapNote $note): bool
    {
        if (! $user->hasPermission('soap_notes.view') || ! $this->sameUnit($user, $note->unit_id)) {
            return false;
        }

        return $note->confidentiality_level !== SoapNoteConfidentiality::Confidential->value
            || $user->hasPermission('soap_notes.view_confidential');
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('soap_notes.create')
            && ($user->hasRole('doctor') || $user->isMaster())
            && ! $user->hasRole('auditor')
            && ! $user->hasRole('nurse')
            && ! $user->hasRole('operator')
            && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, MedicalSoapNote $note): bool
    {
        return $user->hasPermission('soap_notes.update')
            && ($user->hasRole('doctor') || $user->isMaster())
            && $note->status === SoapNoteStatus::Draft->value
            && $this->sameUnit($user, $note->unit_id);
    }

    public function finalize(User $user, MedicalSoapNote $note): bool
    {
        return $user->hasPermission('soap_notes.finalize')
            && ($user->hasRole('doctor') || $user->isMaster())
            && $note->status === SoapNoteStatus::Draft->value
            && $this->sameUnit($user, $note->unit_id);
    }

    public function correct(User $user, MedicalSoapNote $note): bool
    {
        return $user->hasPermission('soap_notes.correct')
            && ($user->hasRole('doctor') || $user->isMaster())
            && $note->status === SoapNoteStatus::Finalized->value
            && $this->sameUnit($user, $note->unit_id);
    }

    public function cancel(User $user, MedicalSoapNote $note): bool
    {
        return $user->hasPermission('soap_notes.cancel')
            && ($user->hasRole('doctor') || $user->isMaster())
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $note->unit_id);
    }

    private function sameUnit(User $user, mixed $unitId): bool
    {
        if ($user->isMaster() || ! $unitId) {
            return true;
        }
        if (! session('current_unit_id')) {
            return $this->belongsToUnit($user, $unitId);
        }

        return (int) session('current_unit_id') === (int) $unitId || $this->belongsToUnit($user, $unitId);
    }

    private function belongsToUnit(User $user, mixed $unitId): bool
    {
        try {
            return Schema::hasTable('unit_user') && $user->activeUnits()->where('units.id', $unitId)->exists();
        } catch (\Throwable) {
            return false;
        }
    }
}
