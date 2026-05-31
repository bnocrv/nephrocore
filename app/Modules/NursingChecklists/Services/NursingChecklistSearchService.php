<?php

namespace App\Modules\NursingChecklists\Services;

use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NursingChecklistSearchService
{
    public function templates(array $filters = []): LengthAwarePaginator
    {
        return NursingChecklistTemplate::query()
            ->withCount('items')
            ->when(session('current_unit_id'), fn ($query, int $unitId) => $query->where(fn ($query) => $query->whereNull('unit_id')->orWhere('unit_id', $unitId)))
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('checklist_type', $type))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
    }

    public function runs(array $filters = []): LengthAwarePaginator
    {
        return NursingChecklistRun::query()
            ->with(['template', 'patient', 'hemodialysisSession'])
            ->forCurrentUnit()
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['template_id'] ?? null, fn ($query, int|string $template) => $query->where('template_id', $template))
            ->latest('started_at')
            ->paginate(15)
            ->withQueryString();
    }
}
