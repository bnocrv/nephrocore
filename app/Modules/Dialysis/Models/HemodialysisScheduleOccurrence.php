<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HemodialysisScheduleOccurrence extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'schedule_slot_id', 'template_id', 'patient_id', 'hemodialysis_session_id', 'dialysis_prescription_id', 'vascular_access_id', 'occurrence_date', 'shift_id', 'room_id', 'station_id', 'machine_id', 'status', 'occurrence_type', 'generated_at', 'confirmed_at', 'cancelled_at', 'cancellation_reason', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['occurrence_date' => 'date', 'generated_at' => 'datetime', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(HemodialysisScheduleSlot::class, 'schedule_slot_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HemodialysisScheduleTemplate::class, 'template_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(DialysisPrescription::class, 'dialysis_prescription_id');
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
}
