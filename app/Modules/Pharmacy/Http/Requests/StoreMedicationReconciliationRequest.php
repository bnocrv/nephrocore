<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicationReconciliationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medication_reconciliations.create') || $this->user()?->hasPermission('medication_reconciliations.update');
    }

    public function rules(): array
    {
        return ['patient_id' => ['required_without:reconciliation', 'exists:patients,id'], 'source' => ['required', Rule::in(['patient_report', 'prescription', 'external_document', 'discharge_summary', 'caregiver_report', 'other'])], 'home_medications' => ['nullable', 'string'], 'current_medications' => ['nullable', 'string'], 'discrepancies' => ['nullable', 'string'], 'actions_taken' => ['nullable', 'string'], 'notes' => ['nullable', 'string']];
    }
}
