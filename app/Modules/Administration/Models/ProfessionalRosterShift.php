<?php

namespace App\Modules\Administration\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisSector;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProfessionalRosterShift extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'roster_id', 'shift_type_id', 'professional_id', 'team_name', 'sector_id', 'room_id', 'role_name', 'shift_date', 'starts_at', 'ends_at', 'status', 'coverage_type', 'required', 'notes', 'created_by', 'updated_by', 'metadata'];

    protected function casts(): array
    {
        return ['shift_date' => 'date', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'required' => 'boolean', 'metadata' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function roster(): BelongsTo
    {
        return $this->belongsTo(ProfessionalRoster::class, 'roster_id');
    }

    public function shiftType(): BelongsTo
    {
        return $this->belongsTo(ProfessionalShiftType::class, 'shift_type_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(DialysisSector::class, 'sector_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DialysisRoom::class, 'room_id');
    }

    public function swapRequests(): HasMany
    {
        return $this->hasMany(ProfessionalShiftSwapRequest::class, 'original_shift_id');
    }

    public function attendanceRecord(): HasOne
    {
        return $this->hasOne(ProfessionalShiftAttendanceRecord::class, 'roster_shift_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotIn('status', ['cancelled', 'missed']);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereHas('roster', fn ($q) => $q->where('status', 'published'));
    }
}
