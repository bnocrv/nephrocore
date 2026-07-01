<?php

namespace App\Modules\Scheduling\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingRuleExecutionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SchedulingRuleExecution extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'rule_id', 'context_type', 'context_payload', 'result_status', 'conflicts_count', 'suggestions_count', 'executed_at', 'executed_by', 'metadata'];

    protected static function booted(): void
    {
        static::creating(fn (self $execution) => $execution->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'context_payload' => 'array',
            'metadata' => 'array',
            'executed_at' => 'datetime',
            'conflicts_count' => 'integer',
            'suggestions_count' => 'integer',
            'context_type' => SchedulingContextType::class,
            'result_status' => SchedulingRuleExecutionStatus::class,
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(SchedulingRule::class, 'rule_id');
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}
