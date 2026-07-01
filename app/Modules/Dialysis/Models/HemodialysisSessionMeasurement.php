<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HemodialysisSessionMeasurement extends Model
{
    use Auditable, BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_session_id', 'measured_at', 'minutes_elapsed', 'systolic_bp', 'diastolic_bp', 'heart_rate', 'temperature', 'glucose', 'blood_flow_rate', 'dialysate_flow_rate', 'venous_pressure', 'arterial_pressure', 'transmembrane_pressure', 'conductivity', 'ultrafiltration_volume', 'notes', 'is_critical', 'critical_reason', 'metadata', 'created_by', 'source', 'source_identifier', 'machine_id', 'station_id', 'alarm_level', 'alarm_code', 'alarm_message', 'is_machine_generated', 'is_manually_entered', 'prescription_deviation', 'deviation_reason', 'reviewed_at', 'reviewed_by'];

    protected static function booted(): void
    {
        static::creating(fn (self $measurement) => $measurement->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['measured_at' => 'datetime', 'temperature' => 'decimal:1', 'glucose' => 'decimal:2', 'conductivity' => 'decimal:2', 'ultrafiltration_volume' => 'decimal:2', 'is_critical' => 'boolean', 'is_machine_generated' => 'boolean', 'is_manually_entered' => 'boolean', 'prescription_deviation' => 'boolean', 'reviewed_at' => 'datetime', 'metadata' => 'array'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
