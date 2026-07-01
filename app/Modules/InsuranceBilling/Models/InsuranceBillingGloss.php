<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossSeverity;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossStatus;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceBillingGloss extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'guide_id', 'guide_item_id', 'batch_id', 'patient_id', 'gloss_code', 'gloss_type', 'severity', 'status', 'reason', 'original_amount', 'glossed_amount', 'accepted_amount', 'detected_at', 'resolved_at', 'resolved_by', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['gloss_type' => InsuranceGlossType::class, 'severity' => InsuranceGlossSeverity::class, 'status' => InsuranceGlossStatus::class, 'original_amount' => 'decimal:2', 'glossed_amount' => 'decimal:2', 'accepted_amount' => 'decimal:2', 'detected_at' => 'datetime', 'resolved_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingGuide::class, 'guide_id');
    }

    public function guideItem(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingGuideItem::class, 'guide_item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingBatch::class, 'batch_id');
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(InsuranceBillingGlossAppeal::class, 'gloss_id');
    }
}
