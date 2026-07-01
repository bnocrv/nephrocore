<?php

namespace App\Modules\Sus\Models;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusApacItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusBillingItem extends Model
{
    use Auditable,SoftDeletes;

    protected $fillable = ['uuid', 'billing_id', 'patient_id', 'reference_type', 'reference_id', 'procedure_code', 'quantity', 'amount', 'status', 'metadata'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'status' => SusApacItemStatus::class, 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(SusBilling::class, 'billing_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function glosses(): HasMany
    {
        return $this->hasMany(SusGloss::class, 'billing_item_id');
    }
}
