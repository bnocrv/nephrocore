<?php

namespace App\Modules\Sus\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Sus\Enums\SusGlossSeverity;
use App\Modules\Sus\Enums\SusGlossStatus;
use App\Modules\Sus\Enums\SusGlossType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SusGloss extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'billing_item_id', 'patient_id', 'gloss_type', 'severity', 'reason', 'amount', 'detected_at', 'resolved_at', 'resolved_by', 'status', 'metadata'];

    protected function casts(): array
    {
        return ['gloss_type' => SusGlossType::class, 'severity' => SusGlossSeverity::class, 'status' => SusGlossStatus::class, 'amount' => 'decimal:2', 'detected_at' => 'datetime', 'resolved_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function billingItem(): BelongsTo
    {
        return $this->belongsTo(SusBillingItem::class, 'billing_item_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
