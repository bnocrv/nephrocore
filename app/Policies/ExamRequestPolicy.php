<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Support\Facades\Schema;

class ExamRequestPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('exam_requests.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, ExamRequest $examRequest): bool
    {
        return $user->hasPermission('exam_requests.view') && $this->sameUnit($user, $examRequest->unit_id);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('exam_requests.create') && ($user->hasRole('doctor') || $user->hasRole('nurse') || $user->isMaster()) && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, ExamRequest $examRequest): bool
    {
        return $user->hasPermission('exam_requests.update') && $examRequest->status !== ExamRequestStatus::Cancelled->value && $this->sameUnit($user, $examRequest->unit_id);
    }

    public function submit(User $user, ExamRequest $examRequest): bool
    {
        return $user->hasPermission('exam_requests.submit') && ($user->hasRole('doctor') || $user->isMaster()) && $examRequest->status !== ExamRequestStatus::Cancelled->value && $this->sameUnit($user, $examRequest->unit_id);
    }

    public function cancel(User $user, ExamRequest $examRequest): bool
    {
        return $user->hasPermission('exam_requests.cancel') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $examRequest->unit_id);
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
