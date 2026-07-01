<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Financial\Enums\FinancialAccountType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FinancialAccount extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'bank_name', 'account_name', 'account_type', 'agency', 'account_number', 'balance', 'active', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['balance' => 'decimal:2', 'active' => 'boolean', 'metadata' => 'array', 'account_type' => FinancialAccountType::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'financial_account_id');
    }

    public function cashFlows(): HasMany
    {
        return $this->hasMany(FinancialCashFlow::class, 'financial_account_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }
}
