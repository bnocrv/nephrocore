<?php

namespace App\Modules\Clinical\Http\Requests;

class CorrectMedicalSoapNoteRequest extends StoreMedicalSoapNoteRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('soap_notes.correct') ?? false;
    }

    public function rules(): array
    {
        return parent::rules() + [
            'correction_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
