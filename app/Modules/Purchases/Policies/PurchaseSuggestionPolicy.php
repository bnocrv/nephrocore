<?php

namespace App\Modules\Purchases\Policies;

use App\Models\User;

class PurchaseSuggestionPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermission('purchase_suggestions.view');
    }
}
