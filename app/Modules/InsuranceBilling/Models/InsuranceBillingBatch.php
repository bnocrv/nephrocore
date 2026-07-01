<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Billing\Models\InsuranceProvider;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\InsuranceBilling\Enums\InsuranceBillingBatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceBillingBatch extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'insurance_provider_id', 'insurance_plan_id', 'tiss_version_id', 'batch_number', 'competence_month', 'competence_year', 'status', 'total_guides', 'total_amount', 'generated_at', 'submitted_at', 'submitted_by', 'processed_at', 'closed_at', 'closed_by', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['status' => InsuranceBillingBatchStatus::class, 'total_amount' => 'decimal:2', 'generated_at' => 'datetime', 'submitted_at' => 'datetime', 'closed_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }

    public function tissVersion(): BelongsTo
    {
        return $this->belongsTo(TissVersion::class);
    }

    public function guides(): HasMany
    {
        return $this->hasMany(InsuranceBillingGuide::class, 'batch_id');
    }

    public function exports(): HasMany
    {
        return $this->hasMany(InsuranceBillingExport::class, 'batch_id');
    }

    public function glosses(): HasMany
    {
        return $this->hasMany(InsuranceBillingGloss::class, 'batch_id');
    }
}
