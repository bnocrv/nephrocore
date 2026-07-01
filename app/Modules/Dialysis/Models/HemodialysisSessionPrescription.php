<?php

namespace App\Modules\Dialysis\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Enums\SessionPrescriptionStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HemodialysisSessionPrescription extends Model
{
    use Auditable, BelongsToUnit;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'hemodialysis_session_id', 'dialysis_prescription_id', 'applied_at', 'applied_by', 'status', 'prescription_snapshot', 'has_overrides', 'override_reason', 'override_data', 'created_by'];

    protected $appends = ['display_status'];

    protected static function booted(): void
    {
        static::creating(fn (self $application) => $application->uuid ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return ['applied_at' => 'datetime', 'prescription_snapshot' => 'array', 'has_overrides' => 'boolean', 'override_data' => 'array'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class, 'hemodialysis_session_id');
    }

    public function dialysisPrescription(): BelongsTo
    {
        return $this->belongsTo(DialysisPrescription::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    public function displayStatus(): Attribute
    {
        return Attribute::get(fn (): string => SessionPrescriptionStatus::tryFrom((string) $this->status)?->label() ?? 'Aplicação');
    }
}
