<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Models\DialysisPrescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DialysisPrescriptionFinalizeService
{
    public function __construct(private readonly DialysisPrescriptionService $prescriptions) {}

    public function finalize(DialysisPrescription $prescription, User $actor, ?Request $request = null): DialysisPrescription
    {
        if ($prescription->status !== DialysisPrescriptionStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Apenas rascunhos podem ser finalizados.']);
        }

        return DB::transaction(function () use ($prescription, $actor, $request): DialysisPrescription {
            $this->prescriptions->setCurrent($prescription, $actor, $request);
            $prescription->forceFill(['finalized_at' => now(), 'finalized_by' => $actor->id, 'reviewed_at' => now(), 'updated_by' => $actor->id])->save();
            $this->createMedicalRecordEntry($prescription, $actor);
            $this->prescriptions->audit('dialysis_prescription.finalized', $prescription, [], $request);
            $this->prescriptions->timelineEvent($prescription, 'Prescrição dialítica finalizada', 'info', $actor, $request);

            return $prescription->refresh();
        });
    }

    private function createMedicalRecordEntry(DialysisPrescription $prescription, User $actor): MedicalRecordEntry
    {
        return MedicalRecordEntry::query()->create(['unit_id' => $prescription->unit_id, 'patient_id' => $prescription->patient_id, 'medical_record_id' => $prescription->medical_record_id, 'category' => 'medical', 'entry_type' => 'dialysis_preparation', 'title' => 'Prescrição dialítica finalizada', 'content' => "{$prescription->prescription_number} v{$prescription->version}. {$prescription->prescription_summary}. Banho: {$prescription->bath_summary}. Anticoagulação: {$prescription->anticoagulation_summary}.", 'status' => 'finalized', 'is_signed' => false, 'recorded_at' => now(), 'metadata' => $this->prescriptions->meta($prescription), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
    }
}
