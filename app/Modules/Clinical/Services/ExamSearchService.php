<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ExamSearchService
{
    public function paginate(Patient $patient, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $patient->examRequests()
            ->withCount(['items', 'attachments'])
            ->with(['items' => fn ($query) => $query->latestFirst()])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, string $priority) => $query->where('priority', $priority))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('requested_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('requested_at', '<=', $to))
            ->when($filters['critical'] ?? null, fn ($query) => $query->critical())
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->whereHas('items', fn ($q) => $q->where('category', $category)))
            ->latestFirst()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function historyForPatient(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        return $this->paginate($patient, $filters, 20);
    }

    public function dashboardMetrics(?int $unitId = null): array
    {
        $requests = ExamRequest::query()->when($unitId, fn ($query, int $unitId) => $query->where('unit_id', $unitId));

        return [
            'pending' => (clone $requests)->pending()->count(),
            'critical' => (clone $requests)->critical()->count(),
            'urgent' => (clone $requests)->whereIn('priority', ['urgent', 'emergency'])->pending()->count(),
            'recent_results' => (clone $requests)->resulted()->where('resulted_at', '>=', now()->subDays(7))->count(),
            'awaiting_review' => (clone $requests)->whereIn('status', ['partially_resulted', 'resulted'])->count(),
        ];
    }
}
