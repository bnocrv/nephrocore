<?php

namespace App\Modules\Pharmacy\Models;

use App\Models\User;
use App\Modules\Administration\Concerns\BelongsToUnit;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Concerns\Auditable;
use App\Modules\Pharmacy\Enums\MedicationReconciliationSource;
use App\Modules\Pharmacy\Enums\MedicationReconciliationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PharmacyMedicationReconciliation extends Model
{
    use Auditable,BelongsToUnit,SoftDeletes;

    protected $table = 'pharmacy_medication_reconciliations';

    protected $fillable = ['uuid', 'unit_id', 'patient_id', 'medical_record_id', 'status', 'source', 'reconciled_at', 'reconciled_by', 'home_medications', 'current_medications', 'discrepancies', 'actions_taken', 'notes', 'metadata', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['reconciled_at' => 'datetime', 'metadata' => 'array', 'status' => MedicationReconciliationStatus::class, 'source' => MedicationReconciliationSource::class];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(ElectronicMedicalRecord::class, 'medical_record_id');
    }

    public function reconciledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
