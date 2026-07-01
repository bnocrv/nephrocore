<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalRecordEpisode;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisSessionShift;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use App\Modules\Pharmacy\Models\PharmacyDispensation;
use App\Modules\Sus\Models\SusApacItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HemodialysisSession extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_schedule_occurrence_id', 'hemodialysis_shift_id', 'medical_record_id', 'episode_id', 'vascular_access_id', 'sector_id', 'room_id', 'station_id', 'machine_id', 'session_number', 'session_date', 'shift', 'status', 'session_type', 'scheduled_start_at', 'scheduled_end_at', 'started_at', 'ended_at', 'cancelled_at', 'prescribed_by', 'started_by', 'ended_by', 'nurse_responsible_id', 'technician_responsible_id', 'physician_professional_id', 'nurse_professional_id', 'technician_professional_id', 'pre_weight', 'post_weight', 'dry_weight', 'weight_gain', 'target_ultrafiltration', 'achieved_ultrafiltration', 'pre_systolic_bp', 'pre_diastolic_bp', 'pre_heart_rate', 'pre_temperature', 'pre_glucose', 'post_systolic_bp', 'post_diastolic_bp', 'post_heart_rate', 'post_temperature', 'post_glucose', 'pre_session_notes', 'post_session_notes', 'nursing_notes', 'clinical_notes', 'cancellation_reason', 'metadata', 'has_incident', 'has_critical_event', 'requires_medical_review', 'created_by', 'updated_by'];

    protected $appends = ['display_status', 'display_shift', 'duration_in_minutes', 'weight_gain_calculated', 'uf_achievement_percent', 'has_critical_incident'];

    protected static function booted(): void
    {
        static::creating(fn (self $session) => $session->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['session_date' => 'date', 'scheduled_start_at' => 'datetime', 'scheduled_end_at' => 'datetime', 'started_at' => 'datetime', 'ended_at' => 'datetime', 'cancelled_at' => 'datetime', 'pre_weight' => 'decimal:2', 'post_weight' => 'decimal:2', 'dry_weight' => 'decimal:2', 'weight_gain' => 'decimal:2', 'target_ultrafiltration' => 'decimal:2', 'achieved_ultrafiltration' => 'decimal:2', 'pre_temperature' => 'decimal:1', 'pre_glucose' => 'decimal:2', 'post_temperature' => 'decimal:1', 'post_glucose' => 'decimal:2', 'has_incident' => 'boolean', 'has_critical_event' => 'boolean', 'requires_medical_review' => 'boolean', 'metadata' => 'array'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function scheduleOccurrence(): BelongsTo
    {
        return $this->belongsTo(HemodialysisScheduleOccurrence::class, 'hemodialysis_schedule_occurrence_id');
    }

    public function operationalShift(): BelongsTo
    {
        return $this->belongsTo(HemodialysisShift::class, 'hemodialysis_shift_id');
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEpisode::class, 'episode_id');
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(DialysisSector::class, 'sector_id');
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

    public function measurements(): HasMany
    {
        return $this->hasMany(HemodialysisSessionMeasurement::class);
    }

    public function indicator(): HasOne
    {
        return $this->hasOne(DialysisSessionIndicator::class, 'session_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(HemodialysisSessionIncident::class);
    }

    public function monitoringAlerts(): HasMany
    {
        return $this->hasMany(HemodialysisMonitoringAlert::class);
    }

    public function susApacItems(): HasMany
    {
        return $this->hasMany(SusApacItem::class, 'hemodialysis_session_id');
    }

    public function nursingChecklistRuns(): HasMany
    {
        return $this->hasMany(NursingChecklistRun::class, 'hemodialysis_session_id');
    }

    public function nursingSAERecords(): HasMany
    {
        return $this->hasMany(NursingSAERecord::class, 'session_id');
    }

    public function pharmacyDispensations(): HasMany
    {
        return $this->hasMany(PharmacyDispensation::class, 'hemodialysis_session_id');
    }

    public function openNursingSAE(): HasOne
    {
        return $this->hasOne(NursingSAERecord::class, 'session_id')->whereIn('status', ['open', 'pending'])->latestOfMany('opened_at');
    }

    public function liveSnapshots(): HasMany
    {
        return $this->hasMany(HemodialysisSessionLiveSnapshot::class);
    }

    public function latestLiveSnapshot(): HasOne
    {
        return $this->hasOne(HemodialysisSessionLiveSnapshot::class)->latestOfMany('snapshot_at');
    }

    public function openMonitoringAlerts(): HasMany
    {
        return $this->monitoringAlerts()->open();
    }

    public function criticalMonitoringAlerts(): HasMany
    {
        return $this->monitoringAlerts()->critical()->open();
    }

    public function sessionPrescription(): HasOne
    {
        return $this->hasOne(HemodialysisSessionPrescription::class);
    }

    public function dialysisPrescription(): HasOneThrough
    {
        return $this->hasOneThrough(DialysisPrescription::class, HemodialysisSessionPrescription::class, 'hemodialysis_session_id', 'id', 'id', 'dialysis_prescription_id');
    }

    public function nurseResponsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_responsible_id');
    }

    public function technicianResponsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_responsible_id');
    }

    public function physicianProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'physician_professional_id');
    }

    public function nurseProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'nurse_professional_id');
    }

    public function technicianProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'technician_professional_id');
    }

    public function prescribedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', HemodialysisSessionStatus::Scheduled->value);
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', HemodialysisSessionStatus::InProgress->value);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', HemodialysisSessionStatus::Completed->value);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', HemodialysisSessionStatus::Cancelled->value);
    }

    public function scopeWithIncidents(Builder $query): Builder
    {
        return $query->where('has_incident', true);
    }

    public function scopeRequiringMedicalReview(Builder $query): Builder
    {
        return $query->where('requires_medical_review', true);
    }

    public function scopeByDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('session_date', $date);
    }

    public function scopeByShift(Builder $query, string $shift): Builder
    {
        return $query->where('shift', $shift);
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => HemodialysisSessionStatus::tryFrom((string) $this->status)?->label() ?? 'Sessão');
    }

    public function displayShift(): Attribute
    {
        return Attribute::get(fn (): string => HemodialysisSessionShift::tryFrom((string) $this->shift)?->label() ?? 'Turno');
    }

    public function durationInMinutes(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->started_at && $this->ended_at ? (int) $this->started_at->diffInMinutes($this->ended_at) : null);
    }

    public function weightGainCalculated(): Attribute
    {
        return Attribute::get(fn (): ?float => $this->pre_weight && $this->dry_weight ? round((float) $this->pre_weight - (float) $this->dry_weight, 2) : null);
    }

    public function ufAchievementPercent(): Attribute
    {
        return Attribute::get(fn (): ?float => $this->target_ultrafiltration && (float) $this->target_ultrafiltration > 0 && $this->achieved_ultrafiltration !== null ? round(((float) $this->achieved_ultrafiltration / (float) $this->target_ultrafiltration) * 100, 1) : null);
    }

    public function hasCriticalIncident(): Attribute
    {
        return Attribute::get(fn (): bool => $this->has_critical_event || $this->incidents->contains('severity', HemodialysisIncidentSeverity::Critical->value));
    }
}
