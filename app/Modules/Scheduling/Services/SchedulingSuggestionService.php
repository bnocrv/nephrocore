<?php

namespace App\Modules\Scheduling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Scheduling\Enums\SchedulingSuggestionStatus;
use App\Modules\Scheduling\Enums\SchedulingSuggestionType;
use App\Modules\Scheduling\Models\SchedulingSuggestion;
use Carbon\Carbon;

class SchedulingSuggestionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $payload, array $context = [], ?User $actor = null): SchedulingSuggestion
    {
        return SchedulingSuggestion::query()->create($payload + [
            'unit_id' => $context['unit_id'],
            'context_type' => $context['context_type'],
            'patient_id' => $context['patient_id'] ?? null,
            'professional_id' => $context['professional_id'] ?? null,
            'room_id' => $context['room_id'] ?? null,
            'station_id' => $context['station_id'] ?? null,
            'machine_id' => $context['machine_id'] ?? null,
            'suggested_start_at' => $context['starts_at'] ?? now(),
            'suggested_end_at' => $context['ends_at'] ?? now()->addMinutes(30),
            'score' => $payload['score'] ?? 50,
            'status' => SchedulingSuggestionStatus::Generated->value,
            'created_by' => $actor?->id,
        ]);
    }

    public function generateAlternatives(array $context, int $count = 3): array
    {
        $startsAt = Carbon::parse($context['starts_at']);
        $duration = $startsAt->diffInMinutes(Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addMinutes(30))) ?: 30;

        return collect(range(1, $count))->map(fn (int $step): array => [
            'suggestion_type' => SchedulingSuggestionType::BestSlot->value,
            'suggested_start_at' => $startsAt->copy()->addMinutes(30 * $step),
            'suggested_end_at' => $startsAt->copy()->addMinutes(30 * $step + $duration),
            'score' => max(10, 100 - ($step * 15)),
            'reason' => 'Alternativa gerada após conflito de agenda.',
            'metadata' => ['offset_minutes' => 30 * $step],
        ])->all();
    }

    public function accept(SchedulingSuggestion $suggestion, User $actor): SchedulingSuggestion
    {
        $suggestion->forceFill(['status' => SchedulingSuggestionStatus::Accepted->value])->save();
        $this->audit->success('scheduling.suggestion_accepted', $suggestion, ['suggestion_id' => $suggestion->id, 'unit_id' => $suggestion->unit_id, 'accepted_by' => $actor->id]);

        return $suggestion->refresh();
    }

    public function reject(SchedulingSuggestion $suggestion, User $actor): SchedulingSuggestion
    {
        $suggestion->forceFill(['status' => SchedulingSuggestionStatus::Rejected->value])->save();
        $this->audit->success('scheduling.suggestion_rejected', $suggestion, ['suggestion_id' => $suggestion->id, 'unit_id' => $suggestion->unit_id, 'rejected_by' => $actor->id]);

        return $suggestion->refresh();
    }
}
