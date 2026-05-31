<?php

namespace App\Modules\Dialysis\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DialysisIndicatorPolicy
{
    public function view(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('dialysis_indicators.view');
    }

    public function calculate(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('dialysis_indicators.calculate');
    }

    public function inputLabData(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('dialysis_indicators.input_lab_data') && $user->hasAnyRole(['doctor', 'nurse', 'master']);
    }

    public function viewTrends(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('dialysis_indicators.view_trends');
    }

    public function viewAdequacyReport(User $user): bool
    {
        return $user->hasPermission('dialysis_indicators.view_adequacy_report');
    }

    public function exportReport(User $user): bool
    {
        return $user->hasPermission('dialysis_indicators.export_report') && $user->hasAnyRole(['doctor', 'administrator', 'master']);
    }

    public function recalculate(User $user, ?Model $model = null): bool
    {
        return $this->sameUnit($model) && $user->hasPermission('dialysis_indicators.recalculate') && $user->hasAnyRole(['doctor', 'administrator', 'master']);
    }

    private function sameUnit(?Model $model): bool
    {
        if (! $model || ! isset($model->unit_id)) {
            return true;
        }

        return ! session('current_unit_id') || (int) $model->unit_id === (int) session('current_unit_id');
    }
}
