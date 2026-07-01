<?php

namespace App\Modules\Scheduling\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Enums\SchedulingRuleType;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SchedulingRule extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'name', 'code', 'description', 'rule_type', 'context_type', 'severity', 'active', 'blocks_scheduling', 'configuration', 'sort_order', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $rule) => $rule->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'blocks_scheduling' => 'boolean',
            'configuration' => 'array',
            'sort_order' => 'integer',
            'rule_type' => SchedulingRuleType::class,
            'context_type' => SchedulingContextType::class,
            'severity' => SchedulingSeverity::class,
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
