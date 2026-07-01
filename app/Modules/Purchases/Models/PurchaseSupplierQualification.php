<?php

namespace App\Modules\Purchases\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Inventory\Models\InventorySupplier;
use App\Modules\Purchases\Enums\SupplierQualificationStatus;
use App\Modules\Purchases\Enums\SupplierRiskLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PurchaseSupplierQualification extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'supplier_id', 'status', 'risk_level', 'qualified_at', 'expires_at', 'approved_by', 'notes', 'documents', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['qualified_at' => 'date', 'expires_at' => 'date', 'documents' => 'array', 'metadata' => 'array', 'status' => SupplierQualificationStatus::class, 'risk_level' => SupplierRiskLevel::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', SupplierQualificationStatus::Approved->value);
    }

    public function scopeSuspended(Builder $query): Builder
    {
        return $query->where('status', SupplierQualificationStatus::Suspended->value);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->approved()->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', today()));
    }
}
