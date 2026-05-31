<?php

namespace App\Services\Clinical;

use App\Models\Base\Patient;
use App\Models\Clinical\MedicalRecord;

class MedicalRecordService
{
    public function openForPatient(Patient $patient): MedicalRecord
    {
        // Prontuario deve ser único por paciente; evoluções e documentos ficam pendurados nele.
        return MedicalRecord::firstOrCreate(
            ['patient_id' => $patient->id],
            ['started_at' => now()->toDateString()]
        );
    }
}
