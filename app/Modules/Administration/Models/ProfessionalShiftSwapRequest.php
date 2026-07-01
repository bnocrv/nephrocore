<?php

namespace App\Modules\Administration\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProfessionalShiftSwapRequest extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'original_shift_id', 'requester_professional_id', 'substitute_professional_id', 'target_shift_id', 'status', 'reason', 'requester_notes', 'approver_notes', 'approved_at', 'approved_by', 'rejected_at', 'rejected_by', 'cancelled_at', 'cancelled_by', 'metadata'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'rejected_at' => 'datetime', 'cancelled_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function originalShift(): BelongsTo
    {
        return $this->belongsTo(ProfessionalRosterShift::class, 'original_shift_id');
    }

    public function requesterProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'requester_professional_id');
    }

    public function substituteProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'substitute_professional_id');
    }

    public function targetShift(): BelongsTo
    {
        return $this->belongsTo(ProfessionalRosterShift::class, 'target_shift_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
