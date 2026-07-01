<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventoryBatchStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryBatch extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'item_id', 'supplier_id', 'location_id', 'batch_number', 'manufacture_date', 'expiration_date', 'quantity_available', 'quantity_reserved', 'unit_cost', 'status', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['manufacture_date' => 'date', 'expiration_date' => 'date', 'quantity_available' => 'decimal:3', 'quantity_reserved' => 'decimal:3', 'unit_cost' => 'decimal:4', 'metadata' => 'array', 'status' => InventoryBatchStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'batch_id');
    }

    public function traceEvents(): HasMany
    {
        return $this->hasMany(InventoryBatchTraceEvent::class, 'batch_id');
    }

    public function recallItems(): HasMany
    {
        return $this->hasMany(InventoryBatchRecallItem::class, 'batch_id');
    }

    public function safetyBlocks(): HasMany
    {
        return $this->hasMany(InventorySafetyBlock::class, 'batch_id');
    }

    public function disposalRecords(): HasMany
    {
        return $this->hasMany(InventoryDisposalRecord::class, 'batch_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', InventoryBatchStatus::Available->value)->where('quantity_available', '>', 0);
    }

    public function scopeFefo(Builder $query): Builder
    {
        return $query->orderByRaw('expiration_date is null, expiration_date asc')->orderBy('created_at');
    }

    public function availableNet(): Attribute
    {
        return Attribute::get(fn (): float => max(0, (float) $this->quantity_available - (float) $this->quantity_reserved));
    }

    public function isExpired(): Attribute
    {
        return Attribute::get(fn (): bool => $this->expiration_date?->isPast() ?? false);
    }
}
