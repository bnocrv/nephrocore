<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HemodialysisScheduleSlot extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'template_id', 'patient_id', 'shift_id', 'room_id', 'station_id', 'machine_id', 'weekday', 'slot_date', 'starts_at', 'ends_at', 'slot_type', 'status', 'priority', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['slot_date' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HemodialysisScheduleTemplate::class, 'template_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(HemodialysisShift::class, 'shift_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DialysisRoom::class, 'room_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class, 'station_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class, 'machine_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(HemodialysisScheduleOccurrence::class, 'schedule_slot_id');
    }
}
