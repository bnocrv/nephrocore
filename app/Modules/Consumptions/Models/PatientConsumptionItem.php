<?php

namespace App\Modules\Consumptions\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Consumptions\Enums\PatientConsumptionItemStatus;
use App\Modules\Consumptions\Enums\PatientConsumptionItemType;
use App\Modules\Consumptions\Enums\PatientConsumptionType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientConsumptionItem extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_consumption_id', 'inventory_item_id', 'batch_id', 'prescription_item_id', 'quantity', 'unit_of_measure', 'item_type', 'consumption_type', 'status', 'unit_cost', 'total_cost', 'returned_quantity', 'wasted_quantity', 'reason', 'metadata', 'movement_id', 'return_movement_id', 'waste_movement_id', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:4', 'total_cost' => 'decimal:4', 'returned_quantity' => 'decimal:3', 'wasted_quantity' => 'decimal:3', 'metadata' => 'array', 'item_type' => PatientConsumptionItemType::class, 'consumption_type' => PatientConsumptionType::class, 'status' => PatientConsumptionItemStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function consumption(): BelongsTo
    {
        return $this->belongsTo(PatientConsumption::class, 'patient_consumption_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    public function prescriptionItem(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescriptionItem::class);
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class);
    }

    public function returnMovement(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class, 'return_movement_id');
    }

    public function wasteMovement(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class, 'waste_movement_id');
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
