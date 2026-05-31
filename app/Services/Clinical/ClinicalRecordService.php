<?php

namespace App\Services\Clinical;

use App\Models\Base\Patient;
use App\Models\Clinical\ClinicalAlert;
use App\Models\Clinical\ClinicalEvolution;
use App\Models\Clinical\MedicalRecord;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClinicalRecordService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function updateMedicalRecord(Patient $patient, array $data, Request $request): MedicalRecord
    {
        return DB::transaction(function () use ($patient, $data, $request): MedicalRecord {
            $record = $patient->medicalRecord()->firstOrCreate([], [
                'created_by' => $request->user()?->id,
            ]);

            $oldValues = $record->getOriginal();

            $record->fill([...$data, 'updated_by' => $request->user()?->id])->save();

            $this->auditLogService->record('medical_record.updated', $record, $oldValues, $record->fresh()->toArray(), $request);

            return $record;
        });
    }

    public function addEvolution(Patient $patient, array $data, Request $request): ClinicalEvolution
    {
        return DB::transaction(function () use ($patient, $data, $request): ClinicalEvolution {
            $evolution = $patient->clinicalEvolutions()->create([
                ...$data,
                'professional_id' => $request->user()?->id,
            ]);

            $this->auditLogService->record('clinical_evolution.created', $evolution, [], $evolution->toArray(), $request);

            return $evolution;
        });
    }

    public function addAlert(Patient $patient, array $data, Request $request): ClinicalAlert
    {
        return DB::transaction(function () use ($patient, $data, $request): ClinicalAlert {
            $alert = $patient->clinicalAlerts()->create([
                ...$data,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_by' => $request->user()?->id,
            ]);

            $this->auditLogService->record('clinical_alert.created', $alert, [], $alert->toArray(), $request);

            return $alert;
        });
    }
}
