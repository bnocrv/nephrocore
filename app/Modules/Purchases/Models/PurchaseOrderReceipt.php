<?php

namespace App\Modules\Purchases\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\DocumentType;
use App\Modules\Purchases\Enums\PurchaseReceiptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PurchaseOrderReceipt extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'purchase_order_id', 'supplier_id', 'receipt_number', 'status', 'received_at', 'posted_at', 'posted_by', 'cancelled_at', 'cancelled_by', 'document_type', 'document_number', 'document_date', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['received_at' => 'datetime', 'posted_at' => 'datetime', 'cancelled_at' => 'datetime', 'document_date' => 'date', 'metadata' => 'array', 'status' => PurchaseReceiptStatus::class, 'document_type' => DocumentType::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderReceiptItem::class, 'purchase_order_receipt_id');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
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
}
