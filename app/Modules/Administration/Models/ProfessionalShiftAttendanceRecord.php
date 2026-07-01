<?php

namespace App\Modules\Administration\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProfessionalShiftAttendanceRecord extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'roster_shift_id', 'professional_id', 'status', 'expected_start_at', 'expected_end_at', 'checked_in_at', 'checked_out_at', 'delay_minutes', 'worked_minutes', 'absence_reason', 'notes', 'recorded_by', 'metadata'];

    protected function casts(): array
    {
        return ['expected_start_at' => 'datetime', 'expected_end_at' => 'datetime', 'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function rosterShift(): BelongsTo
    {
        return $this->belongsTo(ProfessionalRosterShift::class, 'roster_shift_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
