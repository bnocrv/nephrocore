<?php

namespace App\Modules\NursingSAE\Repositories;

use App\Modules\NursingSAE\Models\NursingSAERecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NursingSAERepository
{
    public function paginated(array $filters = []): LengthAwarePaginator
    {
        return NursingSAERecord::query()->with(['patient', 'session', 'latestEvolution'])->forCurrentUnit()->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->latest('opened_at')->paginate(20);
    }
}
