<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Support\Facades\Schema;

class PatientTimelineEventPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_timeline.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function advancedView(User $user, Patient $patient): bool
    {
        return ($user->hasPermission('patient_timeline.advanced_view') || $user->hasPermission('patient_timeline.view'))
            && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, PatientTimelineEvent $event): bool
    {
        return $user->hasPermission('patient_timeline.view')
            && $this->sameUnit($user, $event->unit_id)
            && $this->canSeeVisibility($user, $event);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_timeline.create') && ! $user->hasRole('auditor') && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, PatientTimelineEvent $event): bool
    {
        return $user->hasPermission('patient_timeline.update') && ! $user->hasRole('auditor') && $this->sameUnit($user, $event->unit_id);
    }

    public function delete(User $user, PatientTimelineEvent $event): bool
    {
        return $user->hasPermission('patient_timeline.delete') && ! $user->hasRole('auditor') && $this->sameUnit($user, $event->unit_id);
    }

    public function pin(User $user, PatientTimelineEvent $event): bool
    {
        return $user->hasPermission('patient_timeline.pin') && ! $user->hasRole('auditor') && $this->sameUnit($user, $event->unit_id);
    }

    public function review(User $user, PatientTimelineEvent $event): bool
    {
        return $user->hasPermission('patient_timeline.review')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $event->unit_id)
            && $this->canSeeVisibility($user, $event);
    }

    public function requireAttention(User $user, PatientTimelineEvent $event): bool
    {
        return $user->hasPermission('patient_timeline.require_attention')
            && ! $user->hasRole('auditor')
            && $this->sameUnit($user, $event->unit_id)
            && $this->canSeeVisibility($user, $event);
    }

    public function clearAttention(User $user, PatientTimelineEvent $event): bool
    {
        return $this->requireAttention($user, $event);
    }

    public function managePatientVisibility(User $user, PatientTimelineEvent $event): bool
    {
        if (! $user->hasPermission('patient_timeline.manage_patient_visibility') || $user->hasRole('auditor') || ! $this->sameUnit($user, $event->unit_id)) {
            return false;
        }

        if ($event->visibility === 'confidential' && ! ($user->isMaster() || $user->hasPermission('patient_timeline.view_confidential'))) {
            return false;
        }

        return $this->canSeeVisibility($user, $event);
    }

    public function export(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_timeline.export') && $this->sameUnit($user, $patient->unit_id);
    }

    public function print(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_timeline.print') && $this->sameUnit($user, $patient->unit_id);
    }

    private function canSeeVisibility(User $user, PatientTimelineEvent $event): bool
    {
        return match ($event->visibility) {
            'confidential' => $user->hasPermission('patient_timeline.view_confidential'),
            'restricted' => $user->hasPermission('patient_timeline.view_restricted'),
            default => true,
        };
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
            app(AuditLogger::class)->blocked('patient_timeline.access_blocked', null, ['unit_id' => $unitId], request());

            return false;
        }
    }
}
