<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinancialDreSnapshot extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'reference_month', 'reference_year', 'gross_revenue', 'operational_expenses', 'payroll_expenses', 'supply_expenses', 'tax_expenses', 'net_profit', 'generated_at', 'generated_by', 'metadata'];

    protected function casts(): array
    {
        return ['gross_revenue' => 'decimal:2', 'operational_expenses' => 'decimal:2', 'payroll_expenses' => 'decimal:2', 'supply_expenses' => 'decimal:2', 'tax_expenses' => 'decimal:2', 'net_profit' => 'decimal:2', 'generated_at' => 'datetime', 'metadata' => 'array'];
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
