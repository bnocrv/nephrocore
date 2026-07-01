<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\HealthcareProfessional;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProfessionalSearchService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return HealthcareProfessional::query()->with(['specialties' => fn ($q) => $q->active(), 'unitAssignments.unit'])->search($filters['search'] ?? null)->when($filters['professional_type'] ?? null, fn ($q, $v) => $q->where('professional_type', $v))->when($filters['primary_council'] ?? null, fn ($q, $v) => $q->where('primary_council', $v))->when($filters['professional_status'] ?? null, fn ($q, $v) => $q->where('professional_status', $v))->when($filters['unit_id'] ?? null, fn ($q, $v) => $q->whereHas('unitAssignments', fn ($q) => $q->active()->where('unit_id', $v)))->orderBy('full_name')->paginate(15)->withQueryString();
    }
}
