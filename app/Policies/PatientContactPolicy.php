<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientContact;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Support\Facades\Schema;

class PatientContactPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_contacts.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.view')
            && $this->sameUnit($user, $contact->unit_id)
            && $this->billingScope($user, $contact);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_contacts.create')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.update')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $contact->unit_id)
            && $this->billingScope($user, $contact);
    }

    public function activate(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.activate')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $contact->unit_id);
    }

    public function deactivate(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.deactivate')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $contact->unit_id);
    }

    public function setPrimary(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.set_primary')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $contact->unit_id);
    }

    public function manageAuthorizations(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.manage_authorizations')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $contact->unit_id);
    }

    public function viewSensitiveNotes(User $user, PatientContact $contact): bool
    {
        return $user->hasPermission('patient_contacts.view_sensitive_notes')
            && $this->sameUnit($user, $contact->unit_id);
    }

    private function billingScope(User $user, PatientContact $contact): bool
    {
        if (! $user->hasRole('billing')) {
            return true;
        }

        return $contact->is_financial_responsible || $contact->contact_type === 'financial_responsible';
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
            app(AuditLogger::class)->blocked('patient_contacts.access_blocked', null, ['unit_id' => $unitId], request());

            return false;
        }
    }
}
