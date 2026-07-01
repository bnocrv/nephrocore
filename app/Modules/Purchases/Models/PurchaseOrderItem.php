<?php

namespace App\Modules\Purchases\Models;

use App\Models\User;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Purchases\Enums\PurchaseOrderItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PurchaseOrderItem extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'purchase_order_id', 'item_id', 'status', 'requested_quantity', 'approved_quantity', 'received_quantity', 'unit_price', 'total_price', 'needed_by', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['requested_quantity' => 'decimal:3', 'approved_quantity' => 'decimal:3', 'received_quantity' => 'decimal:3', 'unit_price' => 'decimal:4', 'total_price' => 'decimal:4', 'needed_by' => 'date', 'metadata' => 'array', 'status' => PurchaseOrderItemStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderReceiptItem::class);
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
