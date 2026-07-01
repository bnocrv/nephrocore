<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventorySafetyBlockStatus;
use App\Modules\Inventory\Enums\InventorySafetyBlockType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventorySafetyBlock extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'batch_id', 'item_id', 'block_type', 'reason', 'status', 'blocked_at', 'blocked_by', 'released_at', 'released_by', 'release_reason', 'metadata'];

    protected function casts(): array
    {
        return ['blocked_at' => 'datetime', 'released_at' => 'datetime', 'metadata' => 'array', 'block_type' => InventorySafetyBlockType::class, 'status' => InventorySafetyBlockStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
