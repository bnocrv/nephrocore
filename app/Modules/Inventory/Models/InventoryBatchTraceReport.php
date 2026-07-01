<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\Unit;
use App\Modules\Inventory\Enums\InventoryTraceReportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InventoryBatchTraceReport extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'batch_id', 'item_id', 'report_type', 'title', 'filters', 'generated_at', 'generated_by', 'file_path', 'metadata'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'generated_at' => 'datetime', 'metadata' => 'array', 'report_type' => InventoryTraceReportType::class];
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

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
