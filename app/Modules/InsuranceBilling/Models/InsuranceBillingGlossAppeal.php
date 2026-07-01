<?php

namespace App\Modules\InsuranceBilling\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\InsuranceBilling\Enums\InsuranceGlossAppealStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class InsuranceBillingGlossAppeal extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'gloss_id', 'appeal_number', 'status', 'appeal_reason', 'requested_amount', 'approved_amount', 'submitted_at', 'submitted_by', 'responded_at', 'response_notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['status' => InsuranceGlossAppealStatus::class, 'requested_amount' => 'decimal:2', 'approved_amount' => 'decimal:2', 'submitted_at' => 'datetime', 'responded_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function gloss(): BelongsTo
    {
        return $this->belongsTo(InsuranceBillingGloss::class, 'gloss_id');
    }
}
