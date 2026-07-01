<?php

namespace App\Modules\Financial\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Inventory\Models\InventorySupplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FinancialTransaction extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'financial_account_id', 'cost_center_id', 'category_id', 'patient_id', 'supplier_id', 'transaction_type', 'status', 'document_number', 'reference_type', 'reference_id', 'due_date', 'paid_at', 'amount', 'discount_amount', 'interest_amount', 'penalty_amount', 'net_amount', 'description', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'paid_at' => 'datetime', 'amount' => 'decimal:2', 'discount_amount' => 'decimal:2', 'interest_amount' => 'decimal:2', 'penalty_amount' => 'decimal:2', 'net_amount' => 'decimal:2', 'metadata' => 'array', 'transaction_type' => FinancialTransactionType::class, 'status' => FinancialTransactionStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'category_id');
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(FinancialCostCenter::class, 'cost_center_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function cashFlows(): HasMany
    {
        return $this->hasMany(FinancialCashFlow::class, 'transaction_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'reference_type', 'reference_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeValidForDre(Builder $q): Builder
    {
        return $q->where('status', FinancialTransactionStatus::Paid->value)->where('transaction_type', '!=', FinancialTransactionType::Transfer->value);
    }
}
