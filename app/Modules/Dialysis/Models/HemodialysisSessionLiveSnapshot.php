<?php

namespace App\Modules\Dialysis\Models;

use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Dialysis\Enums\LiveSessionStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HemodialysisSessionLiveSnapshot extends Model
{
    use BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_session_id', 'machine_id', 'station_id', 'snapshot_at', 'status', 'elapsed_minutes', 'remaining_minutes', 'systolic_bp', 'diastolic_bp', 'heart_rate', 'temperature', 'glucose', 'blood_flow_rate', 'dialysate_flow_rate', 'venous_pressure', 'arterial_pressure', 'transmembrane_pressure', 'conductivity', 'ultrafiltration_volume', 'ultrafiltration_rate', 'active_alerts_count', 'critical_alerts_count', 'last_alert_at', 'metadata'];

    protected $appends = ['live_status_label'];

    protected static function booted(): void
    {
        static::creating(fn (self $snapshot) => $snapshot->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['snapshot_at' => 'datetime', 'temperature' => 'decimal:1', 'glucose' => 'decimal:2', 'conductivity' => 'decimal:2', 'ultrafiltration_volume' => 'decimal:2', 'ultrafiltration_rate' => 'decimal:2', 'last_alert_at' => 'datetime', 'metadata' => 'array'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class);
    }

    public function liveStatusLabel(): Attribute
    {
        return Attribute::get(fn (): string => LiveSessionStatus::tryFrom((string) $this->status)?->label() ?? 'Status');
    }
}
