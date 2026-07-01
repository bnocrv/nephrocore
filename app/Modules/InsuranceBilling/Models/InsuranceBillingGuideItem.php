<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingGuideItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceBillingGuideItem extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'guide_id', 'reference_type', 'reference_id', 'procedure_code', 'procedure_name', 'procedure_table', 'quantity', 'unit_amount', 'total_amount', 'execution_date', 'professional_id', 'status', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['status' => InsuranceBillingGuideItemStatus::class, 'quantity' => 'decimal:3', 'unit_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'execution_date' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingGuide::class, 'guide_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
