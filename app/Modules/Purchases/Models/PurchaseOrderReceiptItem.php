<?php

namespace App\Modules\Purchases\Models;

use App\Models\User;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Purchases\Enums\PurchaseReceiptItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PurchaseOrderReceiptItem extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'purchase_order_receipt_id', 'purchase_order_item_id', 'item_id', 'batch_id', 'status', 'received_quantity', 'accepted_quantity', 'rejected_quantity', 'unit_cost', 'batch_number', 'manufacture_date', 'expiration_date', 'rejection_reason', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['received_quantity' => 'decimal:3', 'accepted_quantity' => 'decimal:3', 'rejected_quantity' => 'decimal:3', 'unit_cost' => 'decimal:4', 'manufacture_date' => 'date', 'expiration_date' => 'date', 'metadata' => 'array', 'status' => PurchaseReceiptItemStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderReceipt::class, 'purchase_order_receipt_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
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
