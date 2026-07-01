<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ExamCatalogItem;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ExamCatalogService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function search(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return ExamCatalogItem::query()
            ->active()
            ->search($filters['q'] ?? $filters['search'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->latestFirst()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data, ?User $actor = null, ?Request $request = null): ExamCatalogItem
    {
        $item = ExamCatalogItem::query()->create($data + ['created_by' => $actor?->id, 'updated_by' => $actor?->id]);
        $this->auditLogger->success('exam_catalog.created', $item, ['exam_catalog_item_id' => $item->id], $request);

        return $item->refresh();
    }

    public function update(ExamCatalogItem $item, array $data, ?User $actor = null, ?Request $request = null): ExamCatalogItem
    {
        $old = $item->only(array_keys($data));
        $item->fill($data + ['updated_by' => $actor?->id])->save();
        $this->auditLogger->log(['event' => 'exam_catalog.updated', 'auditable' => $item, 'old_values' => $old, 'new_values' => $item->only(array_keys($data)), 'metadata' => ['exam_catalog_item_id' => $item->id], 'request' => $request]);

        return $item->refresh();
    }

    public function seedInitial(): int
    {
        $items = config('nephrocore.exam_catalog_seed', []);
        foreach ($items as $item) {
            ExamCatalogItem::query()->updateOrCreate(['name' => $item['name']], $item + ['active' => true]);
        }

        return count($items);
    }
}
