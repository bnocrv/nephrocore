<?php

namespace App\Modules\Scheduling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Scheduling\Enums\SchedulingRuleExecutionStatus;
use App\Modules\Scheduling\Models\SchedulingRuleExecution;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchedulingEngineService
{
    public function __construct(
        private readonly SchedulingRuleRegistryService $registry,
        private readonly SchedulingConflictService $conflicts,
        private readonly SchedulingSuggestionService $suggestions,
        private readonly AuditLogger $audit,
    ) {}

    public function evaluate(string $contextType, array $context, ?User $actor = null, bool $persist = true): array
    {
        $context = ['context_type' => $contextType] + $context;
        $items = $this->registry->activeRules($contextType, $context['unit_id'] ?? null);
        $conflicts = [];
        $suggestions = [];
        $messages = [];
        $blocked = false;
        $status = SchedulingRuleExecutionStatus::Passed;

        return DB::transaction(function () use ($items, $contextType, $context, $actor, $persist, &$conflicts, &$suggestions, &$messages, &$blocked, &$status): array {
            foreach ($items as $item) {
                $record = $item['record'];
                $rule = $item['rule'];
                $ruleContext = $context + ['rule_code' => $record->code];
                $result = $rule->evaluate($ruleContext);
                $messages = array_merge($messages, $result->messages);

                foreach ($result->conflicts as $payload) {
                    $conflicts[] = $persist ? $this->conflicts->create($payload, $ruleContext, $actor) : $payload;
                }
                foreach (array_merge($result->suggestions, $result->blocks ? $this->suggestions->generateAlternatives($ruleContext) : []) as $payload) {
                    $suggestions[] = $persist ? $this->suggestions->create($payload, $ruleContext, $actor) : $payload;
                }

                $blockingSeverity = in_array($result->severityValue(), ['blocking', 'critical'], true);

                if ($result->blocks || ($record->blocks_scheduling && ! $result->passed && $blockingSeverity)) {
                    $blocked = true;
                    $status = SchedulingRuleExecutionStatus::Blocked;
                } elseif (! $result->passed && $status !== SchedulingRuleExecutionStatus::Blocked) {
                    $status = SchedulingRuleExecutionStatus::Warning;
                }

                if ($persist) {
                    SchedulingRuleExecution::query()->create([
                        'unit_id' => $context['unit_id'] ?? null,
                        'rule_id' => $record->id,
                        'context_type' => $contextType,
                        'context_payload' => $context,
                        'result_status' => $result->blocks ? SchedulingRuleExecutionStatus::Blocked->value : ($result->passed ? SchedulingRuleExecutionStatus::Passed->value : SchedulingRuleExecutionStatus::Warning->value),
                        'conflicts_count' => count($result->conflicts),
                        'suggestions_count' => count($result->suggestions),
                        'executed_at' => now(),
                        'executed_by' => $actor?->id,
                        'metadata' => ['messages' => $result->messages, 'severity' => $result->severityValue()],
                    ]);
                }
            }

            if ($persist) {
                $this->audit->success('scheduling.engine_executed', null, [
                    'context_type' => $contextType,
                    'unit_id' => $context['unit_id'] ?? null,
                    'conflicts_count' => count($conflicts),
                    'suggestions_count' => count($suggestions),
                    'result_status' => $status->value,
                ]);
            }

            return compact('blocked', 'status', 'conflicts', 'suggestions', 'messages');
        });
    }

    public function assertAllows(string $contextType, array $context, ?User $actor = null): array
    {
        $result = $this->evaluate($contextType, $context, $actor);
        if ($result['blocked']) {
            throw ValidationException::withMessages(['scheduling' => $result['messages'][0] ?? 'Agendamento bloqueado pelo motor de regras.']);
        }

        return $result;
    }
}
