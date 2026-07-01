<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\ExamCatalogItem;

class ExamCatalogItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('exam_catalog.view');
    }

    public function view(User $user, ExamCatalogItem $item): bool
    {
        return $user->hasPermission('exam_catalog.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('exam_catalog.manage');
    }
}
