<?php

namespace App\Modules\ClinicalProtocols\Services;

class ClinicalRuleEvaluatorService
{
    public function evaluate(mixed $actual, string $operator, mixed $threshold = null, array $parameters = []): bool
    {
        return match ($operator) {
            '>', 'gt' => $actual !== null && (float) $actual > (float) $threshold,
            '<', 'lt' => $actual !== null && (float) $actual < (float) $threshold,
            '>=', 'gte' => $actual !== null && (float) $actual >= (float) $threshold,
            '<=', 'lte' => $actual !== null && (float) $actual <= (float) $threshold,
            '=', '==', 'eq' => (string) $actual === (string) $threshold,
            '!=', '<>', 'neq' => (string) $actual !== (string) $threshold,
            'range' => $this->range($actual, $parameters),
            'contains' => $this->contains($actual, $threshold),
            'trend_up' => $this->trend($parameters['values'] ?? [], 'up'),
            'trend_down' => $this->trend($parameters['values'] ?? [], 'down'),
            default => false,
        };
    }

    private function range(mixed $actual, array $parameters): bool
    {
        if ($actual === null) {
            return false;
        }

        $min = $parameters['min'] ?? null;
        $max = $parameters['max'] ?? null;

        return ($min === null || (float) $actual >= (float) $min)
            && ($max === null || (float) $actual <= (float) $max);
    }

    private function contains(mixed $actual, mixed $needle): bool
    {
        if (is_array($actual)) {
            return in_array($needle, $actual, true);
        }

        return str((string) $actual)->lower()->contains(str((string) $needle)->lower()->toString());
    }

    private function trend(array $values, string $direction): bool
    {
        $values = array_values(array_filter($values, fn ($value): bool => is_numeric($value)));

        if (count($values) < 2) {
            return false;
        }

        $first = (float) reset($values);
        $last = (float) end($values);

        return $direction === 'up' ? $last > $first : $last < $first;
    }
}
