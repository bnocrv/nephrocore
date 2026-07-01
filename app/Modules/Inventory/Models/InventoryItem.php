<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventoryItemType;
use App\Modules\Inventory\Enums\InventoryUnitOfMeasure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryItem extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'category_id', 'name', 'code', 'description', 'item_type', 'unit_of_measure', 'controlled', 'medication', 'dialysis_supply', 'requires_batch', 'requires_expiration', 'minimum_stock', 'maximum_stock', 'reorder_point', 'active', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['controlled' => 'boolean', 'medication' => 'boolean', 'dialysis_supply' => 'boolean', 'requires_batch' => 'boolean', 'requires_expiration' => 'boolean', 'minimum_stock' => 'decimal:3', 'maximum_stock' => 'decimal:3', 'reorder_point' => 'decimal:3', 'active' => 'boolean', 'metadata' => 'array', 'item_type' => InventoryItemType::class, 'unit_of_measure' => InventoryUnitOfMeasure::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'item_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'item_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => $this->item_type?->label() ?? 'Item');
    }

    public function displayUnit(): Attribute
    {
        return Attribute::get(fn (): string => $this->unit_of_measure?->label() ?? 'Unidade');
    }
}
