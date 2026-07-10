<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Compliance\Enums\DigitalSignatureStatus;
use App\Modules\Compliance\Models\DigitalSignatureRequest;
use Illuminate\Support\Facades\Schema;

class DigitalSignatureRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('digital_signatures.view');
    }

    public function view(User $user, DigitalSignatureRequest $signatureRequest): bool
    {
        return $user->hasPermission('digital_signatures.view') && $this->sameUnit($user, $signatureRequest->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('digital_signatures.prepare');
    }

    public function sign(User $user, DigitalSignatureRequest $signatureRequest): bool
    {
        return $user->hasPermission('digital_signatures.sign') && $signatureRequest->status === DigitalSignatureStatus::Pending->value && ((int) $signatureRequest->signer_id === (int) $user->id || $user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $signatureRequest->unit_id);
    }

    public function reject(User $user, DigitalSignatureRequest $signatureRequest): bool
    {
        return $user->hasPermission('digital_signatures.reject') && $signatureRequest->status === DigitalSignatureStatus::Pending->value && $this->sameUnit($user, $signatureRequest->unit_id);
    }

    public function cancel(User $user, DigitalSignatureRequest $signatureRequest): bool
    {
        return $user->hasPermission('digital_signatures.cancel') && $signatureRequest->status === DigitalSignatureStatus::Pending->value && $this->sameUnit($user, $signatureRequest->unit_id);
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
