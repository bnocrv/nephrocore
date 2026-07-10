<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Compliance\Models\SignedDocument;
use Illuminate\Support\Facades\Schema;

class SignedDocumentPolicy
{
    public function view(User $user, SignedDocument $signedDocument): bool
    {
        return $user->hasPermission('signed_documents.view') && $this->sameUnit($user, $signedDocument->unit_id);
    }

    public function download(User $user, SignedDocument $signedDocument): bool
    {
        return $user->hasPermission('signed_documents.download') && $this->sameUnit($user, $signedDocument->unit_id);
    }

    public function validate(User $user, SignedDocument $signedDocument): bool
    {
        return $user->hasPermission('signed_documents.validate') && $this->sameUnit($user, $signedDocument->unit_id);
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
