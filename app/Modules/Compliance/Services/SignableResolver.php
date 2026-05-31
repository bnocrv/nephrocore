<?php

namespace App\Modules\Compliance\Services;

use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\PatientDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class SignableResolver
{
    public function resolve(string $type, int|string $id): Model
    {
        $class = $this->map()[$type] ?? (class_exists($type) ? $type : null);

        if (! $class || ! is_subclass_of($class, Model::class)) {
            throw ValidationException::withMessages(['signable_type' => 'Tipo de registro não permitido para assinatura.']);
        }

        return $class::query()->findOrFail($id);
    }

    public function keyFor(Model $model): string
    {
        return array_search($model::class, $this->map(), true) ?: $model::class;
    }

    private function map(): array
    {
        return [
            'medical_record_entry' => MedicalRecordEntry::class,
            'soap_note' => MedicalSoapNote::class,
            'multidisciplinary_note' => MultidisciplinaryNote::class,
            'medical_prescription' => MedicalPrescription::class,
            'patient_document' => PatientDocument::class,
            'exam_request' => ExamRequest::class,
        ];
    }
}
