<?php

namespace App\Models\Inventory;

use App\Models\Base\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBatch extends Model
{
    protected $fillable = ['product_id', 'supplier_id', 'lot_number', 'expires_at', 'current_quantity'];

    protected function casts(): array
    {
        return ['expires_at' => 'date', 'current_quantity' => 'decimal:3'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
