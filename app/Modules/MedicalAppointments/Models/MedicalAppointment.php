<?php

namespace App\Modules\MedicalAppointments\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalRecordEpisode;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentPriority;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MedicalAppointment extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'professional_user_id', 'professional_id', 'medical_record_id', 'episode_id', 'appointment_number', 'appointment_type', 'status', 'priority', 'scheduled_at', 'scheduled_end_at', 'checked_in_at', 'started_at', 'finished_at', 'cancelled_at', 'no_show_at', 'reason', 'clinical_indication', 'notes', 'cancellation_reason', 'rescheduled_from_id', 'created_by', 'updated_by', 'metadata'];

    protected $appends = ['display_type', 'display_status', 'display_priority', 'is_late'];

    protected static function booted(): void
    {
        static::creating(fn (self $appointment) => $appointment->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'scheduled_end_at' => 'datetime', 'checked_in_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'cancelled_at' => 'datetime', 'no_show_at' => 'datetime', 'metadata' => 'array'];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value, MedicalAppointmentStatus::CheckedIn->value, MedicalAppointmentStatus::InProgress->value]);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('scheduled_at', today());
    }

    public function scopeForProfessional(Builder $query, int $professionalId): Builder
    {
        return $query->where('professional_user_id', $professionalId);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_user_id');
    }

    public function healthcareProfessional(): BelongsTo
    {
        return $this->belongsTo(HealthcareProfessional::class, 'professional_id');
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(MedicalRecordEpisode::class, 'episode_id');
    }

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(self::class, 'rescheduled_from_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function displayType(): Attribute
    {
        return Attribute::get(fn (): string => MedicalAppointmentType::tryFrom((string) $this->appointment_type)?->label() ?? 'Consulta');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => MedicalAppointmentStatus::tryFrom((string) $this->status)?->label() ?? 'Status');
    }

    public function displayPriority(): Attribute
    {
        return Attribute::get(fn (): string => MedicalAppointmentPriority::tryFrom((string) $this->priority)?->label() ?? 'Rotina');
    }

    public function isLate(): Attribute
    {
        return Attribute::get(fn (): bool => $this->scheduled_at?->isPast() && in_array($this->status, [MedicalAppointmentStatus::Scheduled->value, MedicalAppointmentStatus::Confirmed->value], true));
    }
}
