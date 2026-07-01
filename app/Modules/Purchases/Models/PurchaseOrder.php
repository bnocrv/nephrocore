<?php

namespace App\Modules\Purchases\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\PurchaseOrderPriority;
use App\Modules\Purchases\Enums\PurchaseOrderStatus;
use App\Modules\Purchases\Enums\PurchaseType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PurchaseOrder extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'supplier_id', 'order_number', 'status', 'priority', 'purchase_type', 'requested_delivery_date', 'expected_delivery_date', 'submitted_at', 'approved_at', 'approved_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'closed_at', 'subtotal', 'discount_total', 'tax_total', 'shipping_total', 'total', 'justification', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['requested_delivery_date' => 'date', 'expected_delivery_date' => 'date', 'submitted_at' => 'datetime', 'approved_at' => 'datetime', 'cancelled_at' => 'datetime', 'closed_at' => 'datetime', 'subtotal' => 'decimal:4', 'discount_total' => 'decimal:4', 'tax_total' => 'decimal:4', 'shipping_total' => 'decimal:4', 'total' => 'decimal:4', 'metadata' => 'array', 'status' => PurchaseOrderStatus::class, 'priority' => PurchaseOrderPriority::class, 'purchase_type' => PurchaseType::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PurchaseOrderReceipt::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [PurchaseOrderStatus::Cancelled->value, PurchaseOrderStatus::Closed->value, PurchaseOrderStatus::Received->value]);
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('status', PurchaseOrderStatus::PendingApproval->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->open()->whereNotNull('expected_delivery_date')->whereDate('expected_delivery_date', '<', today());
    }
}
