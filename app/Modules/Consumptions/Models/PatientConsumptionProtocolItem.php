<?php

namespace App\Modules\Consumptions\Models;

use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientConsumptionProtocolItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'protocol_id', 'inventory_item_id', 'default_quantity', 'unit_of_measure', 'required', 'metadata'];

    protected function casts(): array
    {
        return ['default_quantity' => 'decimal:3', 'required' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function protocol(): BelongsTo
    {
        return $this->belongsTo(PatientConsumptionProtocol::class, 'protocol_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
