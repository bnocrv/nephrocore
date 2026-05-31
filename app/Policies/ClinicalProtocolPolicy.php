<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ClinicalProtocolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('clinical_protocols.view') || $user->hasPermission('clinical_protocols.audit');
    }

    public function view(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $this->viewAny($user);
    }

    public function execute(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model)
            && $user->hasPermission('clinical_protocols.execute')
            && ! $user->hasRole('auditor');
    }

    public function approve(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model)
            && $user->hasPermission('clinical_protocols.approve')
            && $user->hasAnyRole(['doctor', 'master']);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('clinical_protocols.manage') && ! $user->hasRole('auditor');
    }

    public function audit(User $user): bool
    {
        return $user->hasPermission('clinical_protocols.audit');
    }

    private function sameUnit(?Model $model): bool
    {
        if (! $model || ! isset($model->unit_id) || ! $model->unit_id) {
            return true;
        }

        return ! session('current_unit_id') || (int) session('current_unit_id') === (int) $model->unit_id;
    }
}
