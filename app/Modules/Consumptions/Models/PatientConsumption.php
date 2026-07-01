<?php

namespace App\Modules\Consumptions\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Consumptions\Enums\PatientConsumptionContext;
use App\Modules\Consumptions\Enums\PatientConsumptionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PatientConsumption extends Model
{
    use Auditable, BelongsToUnit, SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'hemodialysis_session_id', 'prescription_id', 'procedure_type', 'consumption_context', 'status', 'occurred_at', 'performed_by', 'validated_by', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'metadata' => 'array', 'consumption_context' => PatientConsumptionContext::class, 'status' => PatientConsumptionStatus::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function hemodialysisSession(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescription::class, 'prescription_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PatientConsumptionItem::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', PatientConsumptionStatus::Confirmed->value);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('occurred_at', today());
    }
}
