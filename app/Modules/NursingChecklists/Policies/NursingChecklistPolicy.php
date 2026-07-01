<?php

namespace App\Modules\NursingChecklists\Policies;

use App\Models\User;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;

class NursingChecklistPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('nursing_checklists.view');
    }

    public function view(User $user, NursingChecklistRun|NursingChecklistTemplate $model): bool
    {
        return $user->hasPermission('nursing_checklists.view') || $user->hasPermission('nursing_checklist_templates.view');
    }

    public function run(User $user): bool
    {
        return $user->hasPermission('nursing_checklists.run');
    }

    public function complete(User $user, NursingChecklistRun $run): bool
    {
        return $user->hasPermission('nursing_checklists.complete');
    }

    public function sign(User $user, NursingChecklistRun $run): bool
    {
        return $user->hasPermission('nursing_checklists.sign');
    }

    public function cancel(User $user, NursingChecklistRun $run): bool
    {
        return $user->hasPermission('nursing_checklists.cancel');
    }

    public function manageTemplates(User $user): bool
    {
        return $user->hasPermission('nursing_checklist_templates.view');
    }
}
