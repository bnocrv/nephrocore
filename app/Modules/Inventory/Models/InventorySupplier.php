<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseSupplierQualification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InventorySupplier extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = ['uuid', 'legal_name', 'trade_name', 'document', 'email', 'phone', 'contact_person', 'active', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'supplier_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(PurchaseSupplierQualification::class, 'supplier_id');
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
}
