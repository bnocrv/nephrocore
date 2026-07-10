<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\ExamRequestItem;
use Illuminate\Support\Facades\Schema;

class ExamRequestItemPolicy
{
    public function view(User $user, ExamRequestItem $item): bool
    {
        return $user->hasPermission('exam_requests.view') && $this->sameUnit($user, $item->unit_id);
    }

    public function update(User $user, ExamRequestItem $item): bool
    {
        return $user->hasPermission('exam_requests.update') && $this->sameUnit($user, $item->unit_id);
    }

    public function createResult(User $user, ExamRequestItem $item): bool
    {
        return $user->hasPermission('exam_results.create') && ($user->hasRole('doctor') || $user->hasRole('nurse') || $user->isMaster()) && $this->sameUnit($user, $item->unit_id);
    }

    public function review(User $user, ExamRequestItem $item): bool
    {
        return $user->hasPermission('exam_results.review') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $item->unit_id);
    }

    private function sameUnit(User $user, mixed $unitId): bool
    {
        if ($user->isMaster() || ! $unitId) {
            return true;
        } if (! session('current_unit_id')) {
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
