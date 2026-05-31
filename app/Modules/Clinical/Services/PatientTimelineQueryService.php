<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PatientTimelineQueryService
{
    public function paginated(Patient $patient, User $user, array $filters = []): LengthAwarePaginator
    {
        return $this->query($patient, $user, $filters)
            ->latestFirst()
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();
    }

    public function query(Patient $patient, User $user, array $filters = []): Builder
    {
        return PatientTimelineEvent::query()
            ->with(['createdBy', 'reviewedBy'])
            ->where('patient_id', $patient->id)
            ->forCurrentUnit()
            ->when(! $user->hasPermission('patient_timeline.view_confidential'), fn (Builder $query) => $query->where('visibility', '!=', 'confidential'))
            ->when(! $user->hasPermission('patient_timeline.view_restricted'), fn (Builder $query) => $query->whereNotIn('visibility', ['restricted', 'confidential']))
            ->byCategory($filters['category'] ?? null)
            ->byType($filters['event_type'] ?? $filters['type'] ?? null)
            ->byVisibility($filters['visibility'] ?? null)
            ->when($filters['severity'] ?? null, fn (Builder $query, string $severity) => $query->where('severity', $severity))
            ->when($filters['origin'] ?? null, fn (Builder $query, string $origin) => $query->where(fn (Builder $query) => $query
                ->where('source_label', $origin)
                ->orWhere('source_type', 'like', "%{$origin}%")
                ->orWhere('event_type', $origin)))
            ->when($filters['created_by'] ?? null, fn (Builder $query, string|int $creator) => $query->where('created_by', $creator))
            ->when($this->truthy($filters, 'important'), fn (Builder $query) => $query->important())
            ->when($this->truthy($filters, 'critical'), fn (Builder $query) => $query->critical())
            ->when($this->truthy($filters, 'pinned'), fn (Builder $query) => $query->pinned())
            ->when($this->truthy($filters, 'unreviewed'), fn (Builder $query) => $query->unreviewed())
            ->when($this->truthy($filters, 'patient_visible'), fn (Builder $query) => $query->patientVisible())
            ->when($this->truthy($filters, 'automatic'), fn (Builder $query) => $query->systemGenerated())
            ->when($this->truthy($filters, 'manual'), fn (Builder $query) => $query->manual())
            ->when($this->truthy($filters, 'requires_attention'), fn (Builder $query) => $query->requiresAttention())
            ->when(($filters['mode'] ?? null) === 'care', fn (Builder $query) => $query->clinicallyRelevant())
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('event_occurred_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('event_occurred_at', '<=', $to))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('source_label', 'like', "%{$search}%")
                    ->orWhere('attention_reason', 'like', "%{$search}%")
                    ->orWhere('metadata', 'like', "%{$search}%");
            }));
    }

    public function grouped(LengthAwarePaginator|Collection $events, string $groupBy = 'day'): Collection
    {
        $collection = $events instanceof LengthAwarePaginator ? $events->getCollection() : $events;

        return $collection->groupBy(fn (PatientTimelineEvent $event): string => match ($groupBy) {
            'month' => $event->event_occurred_at?->format('Y-m') ?? 'sem-data',
            'episode' => $event->episode_id ? 'Episódio '.$event->episode_id : 'Sem episódio',
            'category' => $event->human_category,
            'source' => $event->display_source,
            'severity' => $event->human_severity,
            'pinned' => $event->is_pinned ? 'Fixados' : 'Demais eventos',
            'attention' => $event->requires_attention ? 'Exigem atenção' : 'Sem atenção pendente',
            default => $event->event_occurred_at?->format('Y-m-d') ?? 'sem-data',
        });
    }

    public function filterOptions(Patient $patient, User $user): array
    {
        $base = $this->query($patient, $user);

        return [
            'origins' => (clone $base)->select('source_label')->whereNotNull('source_label')->distinct()->orderBy('source_label')->pluck('source_label')->values(),
            'creators' => (clone $base)->with('createdBy')->whereNotNull('created_by')->latestFirst()->limit(50)->get()->pluck('createdBy')->filter()->unique('id')->values(),
        ];
    }

    private function truthy(array $filters, string $key): bool
    {
        return filter_var($filters[$key] ?? false, FILTER_VALIDATE_BOOL);
    }
}
