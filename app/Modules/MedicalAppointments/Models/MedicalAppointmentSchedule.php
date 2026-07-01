<?php

namespace App\Modules\MedicalAppointments\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicalAppointmentSchedule extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'professional_user_id', 'professional_id', 'name', 'specialty', 'appointment_duration_minutes', 'start_time', 'end_time', 'weekdays', 'active', 'metadata', 'created_by', 'updated_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $schedule) => $schedule->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'active' => 'boolean', 'metadata' => 'array'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_user_id');
    }

    public function healthcareProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
