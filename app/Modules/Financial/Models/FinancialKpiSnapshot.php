<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Financial\Enums\FinancialKpiGroup;
use App\Modules\Financial\Enums\FinancialKpiStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinancialKpiSnapshot extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'reference_date', 'reference_month', 'reference_year', 'kpi_code', 'kpi_name', 'kpi_group', 'value', 'previous_value', 'variation_percent', 'target_value', 'status', 'metadata', 'generated_at', 'generated_by'];

    protected function casts(): array
    {
        return ['reference_date' => 'date', 'generated_at' => 'datetime', 'kpi_group' => FinancialKpiGroup::class, 'status' => FinancialKpiStatus::class, 'value' => 'decimal:4', 'previous_value' => 'decimal:4', 'variation_percent' => 'decimal:4', 'target_value' => 'decimal:4', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
