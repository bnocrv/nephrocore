<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Support\Facades\Schema;

class MultidisciplinaryNotePolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('multidisciplinary_notes.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, MultidisciplinaryNote $note): bool
    {
        if (! $user->hasPermission('multidisciplinary_notes.view') || ! $this->sameUnit($user, $note->unit_id)) {
            return false;
        }

        return $note->confidentiality_level !== MultidisciplinaryNoteConfidentiality::Confidential->value
            || $user->hasPermission('multidisciplinary_notes.view_confidential');
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('multidisciplinary_notes.create')
            && ! $user->hasRole('auditor')
            && ! $user->hasRole('operator')
            && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, MultidisciplinaryNote $note): bool
    {
        return $user->hasPermission('multidisciplinary_notes.update')
            && $note->status === MultidisciplinaryNoteStatus::Draft->value
            && $this->canUseDiscipline($user, $note->discipline)
            && $this->sameUnit($user, $note->unit_id);
    }

    public function finalize(User $user, MultidisciplinaryNote $note): bool
    {
        return $user->hasPermission('multidisciplinary_notes.finalize')
            && $note->status === MultidisciplinaryNoteStatus::Draft->value
            && $this->canUseDiscipline($user, $note->discipline)
            && $this->sameUnit($user, $note->unit_id);
    }

    public function correct(User $user, MultidisciplinaryNote $note): bool
    {
        return $user->hasPermission('multidisciplinary_notes.correct')
            && $note->status === MultidisciplinaryNoteStatus::Finalized->value
            && $this->canUseDiscipline($user, $note->discipline)
            && $this->sameUnit($user, $note->unit_id);
    }

    public function cancel(User $user, MultidisciplinaryNote $note): bool
    {
        return $user->hasPermission('multidisciplinary_notes.cancel')
            && ! $user->hasRole('auditor')
            && $this->canUseDiscipline($user, $note->discipline)
            && $this->sameUnit($user, $note->unit_id);
    }

    private function canUseDiscipline(User $user, string $discipline): bool
    {
        if ($user->isMaster()) {
            return true;
        }
        $permission = MultidisciplinaryDiscipline::tryFrom($discipline)?->permission();

        return ! $permission || $user->hasPermission($permission);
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
