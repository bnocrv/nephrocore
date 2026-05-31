<?php

namespace App\Modules\Scheduling\DTOs;

use App\Modules\Scheduling\Enums\SchedulingSeverity;

class SchedulingRuleResult
{
    public function __construct(
        public readonly bool $passed = true,
        public readonly SchedulingSeverity|string $severity = SchedulingSeverity::Info,
        public readonly bool $blocks = false,
        public readonly array $conflicts = [],
        public readonly array $suggestions = [],
        public readonly array $messages = [],
        public readonly array $metadata = [],
    ) {}

    public static function pass(array $messages = [], array $metadata = []): self
    {
        return new self(true, SchedulingSeverity::Info, false, [], [], $messages, $metadata);
    }

    public static function warning(array $conflicts = [], array $suggestions = [], array $messages = [], array $metadata = []): self
    {
        return new self(false, SchedulingSeverity::Warning, false, $conflicts, $suggestions, $messages, $metadata);
    }

    public static function block(array $conflicts = [], array $suggestions = [], array $messages = [], array $metadata = [], SchedulingSeverity $severity = SchedulingSeverity::Blocking): self
    {
        return new self(false, $severity, true, $conflicts, $suggestions, $messages, $metadata);
    }

    public function severityValue(): string
    {
        return $this->severity instanceof SchedulingSeverity ? $this->severity->value : (string) $this->severity;
    }
}
