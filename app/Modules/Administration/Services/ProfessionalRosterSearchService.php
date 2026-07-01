<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\ProfessionalRoster;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProfessionalRosterSearchService
{
    public function paginate(array $f = []): LengthAwarePaginator
    {
        return ProfessionalRoster::query()->forCurrentUnit()->withCount('shifts')->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($f['roster_type'] ?? null, fn ($q, $v) => $q->where('roster_type', $v))->when($f['search'] ?? null, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))->latest('starts_on')->paginate(15)->withQueryString();
    }
}
