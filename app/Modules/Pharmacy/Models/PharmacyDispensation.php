<?php

namespace App\Modules\Pharmacy\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Pharmacy\Enums\PharmacyDispensationStatus;
use App\Modules\Pharmacy\Enums\PharmacyDispensationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PharmacyDispensation extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'prescription_id', 'hemodialysis_session_id', 'dispensation_number', 'status', 'dispensation_type', 'requested_at', 'dispensed_at', 'dispensed_by', 'delivered_at', 'delivered_to', 'cancelled_at', 'cancellation_reason', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime', 'dispensed_at' => 'datetime', 'delivered_at' => 'datetime', 'cancelled_at' => 'datetime', 'metadata' => 'array', 'status' => PharmacyDispensationStatus::class, 'dispensation_type' => PharmacyDispensationType::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(MedicalPrescription::class, 'prescription_id');
    }

    public function hemodialysisSession(): BelongsTo
    {
        return $this->belongsTo(HemodialysisSession::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PharmacyDispensationItem::class, 'dispensation_id');
    }

    public function dispensedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }
}
