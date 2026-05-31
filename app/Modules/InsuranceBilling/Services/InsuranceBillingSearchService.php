<?php

namespace App\Modules\InsuranceBilling\Services;

use App\Modules\InsuranceBilling\Models\InsuranceBillingGuide;

class InsuranceBillingSearchService
{
    public function guides(array $filters = [])
    {
        return InsuranceBillingGuide::query()
            ->forCurrentUnit()
            ->with('patient')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('guide_number', 'like', "%{$search}%"))
            ->latest()
            ->paginate();
    }
}
