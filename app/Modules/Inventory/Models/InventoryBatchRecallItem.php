<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventoryBatchRecallItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryBatchRecallItem extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'recall_id', 'batch_id', 'item_id', 'unit_id', 'affected_quantity', 'located_quantity', 'consumed_quantity', 'quarantined_quantity', 'disposed_quantity', 'status', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['affected_quantity' => 'decimal:3', 'located_quantity' => 'decimal:3', 'consumed_quantity' => 'decimal:3', 'quarantined_quantity' => 'decimal:3', 'disposed_quantity' => 'decimal:3', 'metadata' => 'array', 'status' => InventoryBatchRecallItemStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function recall(): BelongsTo
    {
        return $this->belongsTo(InventoryBatchRecall::class, 'recall_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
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
