<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventoryAlertStatus;
use App\Modules\Inventory\Enums\InventoryExpirationAlertLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryRecallAlert extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'recall_id', 'batch_id', 'item_id', 'alert_level', 'status', 'affected_quantity', 'consumed_quantity', 'patients_impacted_count', 'sessions_impacted_count', 'detected_at', 'resolved_at', 'resolved_by', 'metadata'];

    protected function casts(): array
    {
        return ['affected_quantity' => 'decimal:3', 'consumed_quantity' => 'decimal:3', 'detected_at' => 'datetime', 'resolved_at' => 'datetime', 'metadata' => 'array', 'alert_level' => InventoryExpirationAlertLevel::class, 'status' => InventoryAlertStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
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

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
