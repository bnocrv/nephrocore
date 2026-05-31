<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\PatientDocumentCategory;

class PatientDocumentCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patient_documents.manage_categories');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patient_documents.manage_categories') && ! $user->hasRole('auditor');
    }

    public function update(User $user, PatientDocumentCategory $category): bool
    {
        return $user->hasPermission('patient_documents.manage_categories') && ! $user->hasRole('auditor');
    }
}
