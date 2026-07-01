<?php

namespace App\Modules\Pharmacy\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Pharmacy\Enums\PharmacyDispensationItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PharmacyDispensationItem extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'dispensation_id', 'inventory_item_id', 'batch_id', 'prescribed_item_id', 'quantity', 'unit_of_measure', 'status', 'returned_quantity', 'wasted_quantity', 'administered_quantity', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'returned_quantity' => 'decimal:3', 'wasted_quantity' => 'decimal:3', 'administered_quantity' => 'decimal:3', 'metadata' => 'array', 'status' => PharmacyDispensationItemStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function dispensation(): BelongsTo
    {
        return $this->belongsTo(PharmacyDispensation::class, 'dispensation_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function prescribedItem(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescriptionItem::class, 'prescribed_item_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
