<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Enums\InventoryBatchRecallSeverity;
use App\Modules\Inventory\Enums\InventoryBatchRecallStatus;
use App\Modules\Inventory\Enums\InventoryBatchRecallType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventoryBatchRecall extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'recall_number', 'title', 'description', 'recall_type', 'severity', 'status', 'supplier_id', 'issued_at', 'due_at', 'closed_at', 'closed_by', 'closure_notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'due_at' => 'datetime', 'closed_at' => 'datetime', 'metadata' => 'array', 'recall_type' => InventoryBatchRecallType::class, 'severity' => InventoryBatchRecallSeverity::class, 'status' => InventoryBatchRecallStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function recallItems(): HasMany
    {
        return $this->hasMany(InventoryBatchRecallItem::class, 'recall_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [InventoryBatchRecallStatus::Open->value, InventoryBatchRecallStatus::Investigating->value, InventoryBatchRecallStatus::Quarantining->value]);
    }
}
