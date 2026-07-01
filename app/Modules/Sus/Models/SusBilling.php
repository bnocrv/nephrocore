<?php

namespace App\Modules\Sus\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusBillingStatus;
use App\Modules\Sus\Enums\SusBillingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusBilling extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'competency_id', 'billing_type', 'status', 'total_amount', 'total_items', 'exported_at', 'exported_by', 'processed_at', 'processed_by', 'metadata'];

    protected function casts(): array
    {
        return ['billing_type' => SusBillingType::class, 'status' => SusBillingStatus::class, 'total_amount' => 'decimal:2', 'exported_at' => 'datetime', 'processed_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(SusCompetency::class, 'competency_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SusBillingItem::class, 'billing_id');
    }

    public function exportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exported_by');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
