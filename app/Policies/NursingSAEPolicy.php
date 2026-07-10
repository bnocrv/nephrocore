<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NursingSAEPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('nursing_sae.view') || $user->hasPermission('nursing_sae.audit');
    }

    public function view(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('nursing_sae.create') && $user->hasAnyRole(['nurse', 'master']);
    }

    public function update(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.update') && ! $user->hasRole('auditor');
    }

    public function close(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.close') && $user->hasAnyRole(['nurse', 'master']);
    }

    public function check(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.check_interventions') && ! $user->hasRole('auditor');
    }

    public function dashboard(User $user): bool
    {
        return $user->hasPermission('nursing_sae.dashboard');
    }

    public function audit(User $user): bool
    {
        return $user->hasPermission('nursing_sae.audit');
    }

    public function viewNandaCatalog(User $user): bool
    {
        return $user->hasPermission('nursing_sae.nanda.view');
    }

    public function linkNandaDiagnosis(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.nanda.link') && ! $user->hasRole('auditor');
    }

    public function viewNandaSuggestions(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.nanda.suggest');
    }

    public function confirmNandaSuggestion(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.nanda.link') && ! $user->hasRole('auditor');
    }

    public function manageNandaCatalog(User $user): bool
    {
        return $user->hasPermission('nursing_sae.nanda.manage_catalog');
    }

    public function viewNicCatalog(User $user): bool
    {
        return $user->hasPermission('nursing_sae.nic.view');
    }

    public function viewNicSuggestions(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.nic.suggest');
    }

    public function createNicPrescription(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.nic.prescribe') && $user->hasAnyRole(['nurse', 'master']);
    }

    public function linkNicPrescription(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('nursing_sae.nic.link') && ! $user->hasRole('auditor');
    }

    public function manageNicCatalog(User $user): bool
    {
        return $user->hasPermission('nursing_sae.nic.manage_catalog');
    }

    private function sameUnit(?Model $model): bool
    {
        if (! $model || ! isset($model->unit_id) || ! $model->unit_id) {
            return true;
        }

        return ! session('current_unit_id') || (int) session('current_unit_id') === (int) $model->unit_id;
    }
}
