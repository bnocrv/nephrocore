<?php

namespace App\Services\Clinical;

use App\Models\Base\Patient;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PatientService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function create(array $data, Request $request): Patient
    {
        return DB::transaction(function () use ($data, $request): Patient {
            $data = $this->preparePatientData($data, $request);

            $patient = Patient::create([
                ...$data,
                'name' => $data['full_name'],
                'document_number' => $data['cpf'] ?? null,
                'health_insurance_provider_id' => $data['health_insurance_id'] ?? null,
                'emergency_contact_name' => $data['emergency_contact'] ?? null,
                'emergency_contact_phone' => $data['emergency_phone'] ?? null,
                'is_active' => ($data['status'] ?? 'active') === 'active',
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $patient->medicalRecord()->firstOrCreate([], [
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $this->auditLogService->record('patient.created', $patient, [], $patient->toArray(), $request);

            return $patient;
        });
    }

    public function update(Patient $patient, array $data, Request $request): Patient
    {
        return DB::transaction(function () use ($patient, $data, $request): Patient {
            $oldValues = $patient->getOriginal();
            $data = $this->preparePatientData($data, $request, $patient);

            $patient->fill([
                ...$data,
                'name' => $data['full_name'],
                'document_number' => $data['cpf'] ?? null,
                'health_insurance_provider_id' => $data['health_insurance_id'] ?? null,
                'emergency_contact_name' => $data['emergency_contact'] ?? null,
                'emergency_contact_phone' => $data['emergency_phone'] ?? null,
                'is_active' => ($data['status'] ?? 'active') === 'active',
                'updated_by' => $request->user()?->id,
            ])->save();

            $this->auditLogService->record('patient.updated', $patient, $oldValues, $patient->fresh()->toArray(), $request);

            return $patient;
        });
    }

    public function delete(Patient $patient, Request $request): void
    {
        DB::transaction(function () use ($patient, $request): void {
            $oldValues = $patient->toArray();
            $patient->delete();
            $this->auditLogService->record('patient.deleted', $patient, $oldValues, [], $request);
        });
    }

    private function preparePatientData(array $data, Request $request, ?Patient $patient = null): array
    {
        $data = Arr::except($data, ['photo']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('patients/photos', 'public');
        } elseif ($patient) {
            $data['photo'] = $patient->photo;
        }

        return $data;
    }
}
