<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Financial\Enums\FinancialIndicatorCalculationType;
use App\Modules\Financial\Enums\FinancialKpiGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FinancialStrategicIndicator extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'code', 'name', 'description', 'indicator_group', 'calculation_type', 'target_value', 'warning_threshold', 'critical_threshold', 'active', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['indicator_group' => FinancialKpiGroup::class, 'calculation_type' => FinancialIndicatorCalculationType::class, 'active' => 'boolean', 'target_value' => 'decimal:4', 'warning_threshold' => 'decimal:4', 'critical_threshold' => 'decimal:4', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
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
