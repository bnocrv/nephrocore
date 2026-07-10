<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamResultAttachment;
use Illuminate\Support\Facades\Schema;

class ExamResultAttachmentPolicy
{
    public function upload(User $user, ExamRequest $examRequest): bool
    {
        return $user->hasPermission('exam_attachments.upload') && ($user->hasRole('doctor') || $user->hasRole('nurse') || $user->isMaster()) && $this->sameUnit($user, $examRequest->unit_id);
    }

    public function download(User $user, ExamResultAttachment $attachment): bool
    {
        return $user->hasPermission('exam_attachments.download') && $this->sameUnit($user, $attachment->unit_id);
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
