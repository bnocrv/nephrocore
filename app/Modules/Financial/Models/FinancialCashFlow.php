<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Financial\Enums\FinancialCashFlowType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinancialCashFlow extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'transaction_id', 'financial_account_id', 'flow_type', 'occurred_at', 'amount', 'balance_after', 'notes', 'metadata', 'created_by'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'amount' => 'decimal:2', 'balance_after' => 'decimal:2', 'metadata' => 'array', 'flow_type' => FinancialCashFlowType::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinancialTransaction::class, 'transaction_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
