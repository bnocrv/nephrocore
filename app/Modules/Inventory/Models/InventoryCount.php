<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventoryCountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryCount extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'location_id', 'item_id', 'batch_id', 'expected_quantity', 'counted_quantity', 'difference', 'status', 'counted_at', 'counted_by', 'adjustment_movement_id', 'notes', 'metadata'];

    protected function casts(): array
    {
        return ['expected_quantity' => 'decimal:3', 'counted_quantity' => 'decimal:3', 'difference' => 'decimal:3', 'counted_at' => 'datetime', 'metadata' => 'array', 'status' => InventoryCountStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function adjustmentMovement(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class, 'adjustment_movement_id');
    }
}
