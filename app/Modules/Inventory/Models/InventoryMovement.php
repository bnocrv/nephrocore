<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Inventory\Enums\InventoryMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class InventoryMovement extends Model
{
    use Auditable, BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'item_id', 'batch_id', 'location_id', 'target_location_id', 'movement_type', 'quantity', 'unit_cost', 'total_cost', 'reference_type', 'reference_id', 'patient_id', 'hemodialysis_session_id', 'reason', 'occurred_at', 'performed_by', 'metadata', 'created_by'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:4', 'total_cost' => 'decimal:4', 'occurred_at' => 'datetime', 'metadata' => 'array', 'movement_type' => InventoryMovementType::class];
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

    public function targetLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'target_location_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function hemodialysisSession(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'reference_type', 'reference_id');
    }
}
